<?php

namespace App\Http\Controllers;

use App\Models\PpapPackage;
use App\Models\PpapElement;
use App\Models\PpapElementDefinition;
use App\Models\PpapElementFile;
use App\Models\Part;
use App\Models\Supplier;
use App\Http\Requests\StorePpapPackageRequest;
use App\Http\Requests\StorePpapElementRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Services\AuditService;
use App\Services\DocumentStorageService;
use App\Services\WorkflowEngine;

class PpapPackageController extends Controller
{
    protected AuditService $auditService;
    protected WorkflowEngine $workflowEngine;
    protected DocumentStorageService $documentStorage;

    public function __construct(
        AuditService $auditService,
        WorkflowEngine $workflowEngine,
        ?DocumentStorageService $documentStorage = null
    ) {
        $this->auditService = $auditService;
        $this->workflowEngine = $workflowEngine;
        $this->documentStorage = $documentStorage ?? app(DocumentStorageService::class);
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $isSupplier = $user && $user->hasRole('supplier') && ! $user->isAdmin();

        $query = Part::with([
            'drawings', 
            'dfmeas', 
            'pfmeas', 
            'processFlows', 
            'controlPlans', 
            'ppapPackages.elements.files', 
            'supplier', 
            'owner'
        ]);

        if ($isSupplier) {
            $query->where('supplier_id', $user->supplier_id ?? 0);
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function($q) use ($search) {
                $q->where('part_number', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%");
            });
        }

        $allParts = $query->get();

        // Calculate metrics
        $partsData = $allParts->map(function ($part) {
            $readiness = $part->audit_readiness;
            return [
                'part' => $part,
                'readiness' => $readiness,
                'package' => $part->ppapPackages->first() ?? $part->primary_ppap_package,
            ];
        });

        $filter = $request->query('gap_filter');
        if ($filter === 'missing') {
            $filteredParts = $partsData->filter(fn($item) => $item['readiness']['missing_gaps'] > 0);
        } elseif ($filter === 'ready') {
            $filteredParts = $partsData->filter(fn($item) => $item['readiness']['missing_gaps'] === 0);
        } else {
            $filteredParts = $partsData;
        }

        $totalPartsCount = $partsData->count();
        $partsWithGapsCount = $partsData->filter(fn($item) => $item['readiness']['missing_gaps'] > 0)->count();
        $fullyReadyPartsCount = $partsData->filter(fn($item) => $item['readiness']['missing_gaps'] === 0)->count();
        $avgReadiness = $totalPartsCount > 0 ? round($partsData->avg(fn($item) => $item['readiness']['percent'])) : 0;

        return view('ppap.index', compact(
            'filteredParts', 
            'totalPartsCount', 
            'partsWithGapsCount', 
            'fullyReadyPartsCount', 
            'avgReadiness',
            'filter'
        ));
    }

    public function create()
    {
        $parts = Part::with(['customer', 'supplier'])->whereNotIn('status', ['rejected', 'archived'])->get();
        $suppliers = Supplier::all();
        return view('ppap.create', compact('parts', 'suppliers'));
    }

    public function store(StorePpapPackageRequest $request)
    {
        $validated = $request->validated();
        $part = Part::with('customer')->find($validated['part_id']);
        $customer = $part?->customer;
        $level = isset($validated['level']) && $validated['level'] !== null
            ? (int) $validated['level']
            : ($customer?->getDefaultSubmissionLevel() ?? 3);

        $ppap = PpapPackage::create(array_merge($validated, [
            'level' => $level,
            'submission_level' => 'level_'.$level,
            'owner_id' => auth()->id() ?? $request->owner_id ?? null,
            'status' => 'draft',
        ]));

        $ppap->initializeOrSyncElements($customer);

        $this->auditService->log('created', 'PpapPackage', $ppap->id, null, "PPAP Package created at level {$level} with customer CSR element requirements");

        return redirect()->route('ppap.show', $ppap)->with('success', 'PPAP Quality Vault initialized.');
    }

    public function show(PpapPackage $ppap)
    {
        $this->authorize('view', $ppap);
        $ppap->load([
            'part.drawings', 
            'part.dfmeas', 
            'part.pfmeas', 
            'part.processFlows', 
            'part.controlPlans', 
            'part.workInstructions', 
            'part.changeRequests',
            'part.supplier', 
            'owner', 
            'elements.reviewer',
            'elements.files.uploadedBy'
        ]);
        return view('ppap.show', compact('ppap'));
    }

    public function edit(PpapPackage $ppap)
    {
        return view('ppap.edit', compact('ppap'));
    }

    public function update(Request $request, PpapPackage $ppap)
    {
        $data = $request->validate(['level' => 'required|in:1,2,3,4,5']);
        $level = (int) $data['level'];
        $ppap->update([
            'level' => $level,
            'submission_level' => 'level_'.$level,
        ]);
        $ppap->initializeOrSyncElements($ppap->part?->customer);

        return redirect()->route('ppap.show', $ppap)->with('success', 'PPAP Package updated.');
    }

    public function destroy(PpapPackage $ppap)
    {
        $ppap->delete();
        return redirect()->route('ppap.index')->with('success', 'PPAP Package deleted.');
    }

    public function syncCsr(PpapPackage $ppap)
    {
        $this->authorize('view', $ppap);

        $statusVal = $ppap->status instanceof \BackedEnum ? $ppap->status->value : (string) $ppap->status;
        if (in_array($statusVal, ['approved', 'released'], true)) {
            return back()->with('error', 'Approved or released PPAP packages cannot be overwritten from the Customer CSR matrix.');
        }

        $customer = $ppap->part?->customer;
        if (! $customer) {
            return back()->with('error', 'This part has no Customer assigned to sync CSR requirements from.');
        }

        $ppap->initializeOrSyncElements($customer);
        $this->auditService->log(
            'csr_synced',
            'PpapPackage',
            $ppap->id,
            null,
            "Synced PPAP element requirements from Customer CSR ({$customer->name})"
        );

        return back()->with('success', "Element requirements synced from {$customer->name}'s CSR matrix.");
    }

    public function manageElements(PpapPackage $ppap)
    {
        $this->authorize('view', $ppap);
        $ppap->load('elements.files');
        return view('ppap.elements', compact('ppap'));
    }

    public function updateElement(StorePpapElementRequest $request, PpapPackage $ppap, PpapElement $element)
    {
        $this->authorize('upload', $ppap);

        if ($request->hasFile('file')) {
            $stored = $this->documentStorage->storeControlledFile($request->file('file'), 'ppap_elements');

            // Legacy single-file fields update
            $element->file_path = $stored['path'];
            $element->file_name = $stored['file_name'];

            // Multi-file attachment creation
            $element->files()->create([
                'file_path' => $stored['path'],
                'file_name' => $stored['file_name'],
                'file_size' => $stored['file_size'],
                'sha256' => $stored['sha256'],
                'mime_type' => $stored['mime_type'],
                'document_tag' => $request->input('document_tag') ?? 'General Document',
                'expiration_date' => $request->input('expiration_date'),
                'approval_status' => $request->input('status') ?? $request->input('approval_status') ?? 'pending',
                'audit_remarks' => $request->input('comments'),
                'uploaded_by' => auth()->id(),
            ]);
        }

        $element->update([
            'approval_status' => $request->status ?? $request->approval_status ?? 'pending',
            'comments' => $request->comments
        ]);

        $this->auditService->log('updated', 'PpapElement', $element->id, null, 'PPAP Element updated: ' . $element->element_name);

        return redirect()->route('ppap.show', $ppap)
            ->with('success', 'PPAP Element updated successfully.')
            ->with('active_element_id', $element->id);
    }

    public function downloadElementFile(PpapElementFile $file)
    {
        $this->authorize('view', $file->ppapElement->ppapPackage);

        return $this->documentStorage->download((string) $file->file_path, (string) $file->file_name);
    }

    public function updateElementFile(Request $request, PpapElementFile $file)
    {
        $this->authorize('upload', $file->ppapElement->ppapPackage);

        $validated = $request->validate([
            'document_tag' => 'nullable|string|max:100',
            'expiration_date' => 'nullable|date',
            'audit_remarks' => 'nullable|string',
            'approval_status' => 'nullable|string|in:pending,submitted,under_review,approved,rejected,waived',
            'replacement_file' => 'nullable|file|max:20480',
        ]);

        if ($request->hasFile('replacement_file')) {
            $stored = $this->documentStorage->storeControlledFile($request->file('replacement_file'), 'ppap_elements');
            $fileStatus = is_object($file->approval_status) && isset($file->approval_status->value)
                ? $file->approval_status->value
                : (string) $file->approval_status;

            // Preserve immutability for approved documents: create a new versioned record and mark prior record superseded
            if ($fileStatus === 'approved') {
                $oldDisk = $this->documentStorage->resolveDiskForPath((string) $file->file_path);
            if ($oldDisk) {
                Storage::disk($oldDisk)->delete($file->file_path);
            }

            $file->update(['is_superseded' => true]);

                $newVersion = PpapElementFile::create([
                    'ppap_element_id' => $file->ppap_element_id,
                    'file_path' => $stored['path'],
                    'file_name' => $stored['file_name'],
                    'file_size' => $stored['file_size'],
                    'sha256' => $stored['sha256'],
                    'mime_type' => $stored['mime_type'],
                    'document_tag' => $validated['document_tag'] ?? $file->document_tag,
                    'expiration_date' => $validated['expiration_date'] ?? $file->expiration_date,
                    'audit_remarks' => $validated['audit_remarks'] ?? $file->audit_remarks,
                    'approval_status' => $validated['approval_status'] ?? 'submitted',
                    'version' => ($file->version ?? 1) + 1,
                    'is_superseded' => false,
                    'uploaded_by' => auth()->id(),
                ]);

                $this->auditService->log('version_created', 'PpapElementFile', $newVersion->id, (string) $newVersion->version, 'Immutable replacement version created for ' . $file->file_name);

                return redirect()->back()
                    ->with('success', 'New immutable document version created.')
                    ->with('active_element_id', $file->ppap_element_id)
                    ->with('active_file_id', $newVersion->id);
            }

            $oldDisk = $this->documentStorage->resolveDiskForPath((string) $file->file_path);
            if ($oldDisk) {
                Storage::disk($oldDisk)->delete($file->file_path);
            }

            $file->update([
                'document_tag' => $validated['document_tag'] ?? $file->document_tag,
                'expiration_date' => $validated['expiration_date'] ?? $file->expiration_date,
                'audit_remarks' => $validated['audit_remarks'] ?? $file->audit_remarks,
                'approval_status' => $validated['approval_status'] ?? $fileStatus,
                'file_path' => $stored['path'],
                'file_name' => $stored['file_name'],
                'file_size' => $stored['file_size'],
                'sha256' => $stored['sha256'],
                'mime_type' => $stored['mime_type'],
                'version' => ($file->version ?? 1) + 1,
                'uploaded_by' => auth()->id(),
            ]);
        } else {
            $oldDisk = $this->documentStorage->resolveDiskForPath((string) $file->file_path);
            if ($oldDisk) {
                Storage::disk($oldDisk)->delete($file->file_path);
            }

            $file->update([
                'document_tag' => $validated['document_tag'] ?? $file->document_tag,
                'expiration_date' => $validated['expiration_date'] ?? $file->expiration_date,
                'audit_remarks' => $validated['audit_remarks'] ?? $file->audit_remarks,
                'approval_status' => $validated['approval_status'] ?? $file->approval_status,
            ]);
        }

        $this->auditService->log('updated', 'PpapElementFile', $file->id, null, 'Vault Document metadata updated: ' . $file->file_name);

        return redirect()->back()
            ->with('success', 'Vault document details updated successfully.')
            ->with('active_element_id', $file->ppap_element_id)
            ->with('active_file_id', $file->id);
    }

    public function auditElementFile(Request $request, PpapElementFile $file)
    {
        $this->authorize('review', $file->ppapElement->ppapPackage);

        $validated = $request->validate([
            'approval_status' => 'required|string|in:pending,submitted,under_review,approved,rejected,waived',
            'audit_remarks' => $request->input('approval_status') === 'rejected' ? 'required|string|min:3' : 'nullable|string',
        ]);

        $file->update([
            'approval_status' => $validated['approval_status'],
            'audit_remarks' => $validated['audit_remarks'],
            'reviewer_id' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        // Sync with parent element if needed
        $element = $file->ppapElement;
        if ($element) {
            $allApproved = $element->files()->where('approval_status', '!=', 'approved')->count() === 0;
            $anyRejected = $element->files()->where('approval_status', 'rejected')->exists();

            if ($anyRejected) {
                $element->update(['approval_status' => 'rejected']);
            } elseif ($allApproved && $element->files()->count() > 0) {
                $element->update(['approval_status' => 'approved']);
            }
        }

        $this->auditService->log('audited', 'PpapElementFile', $file->id, null, "Audited Vault Document {$file->file_name}: " . ucfirst($validated['approval_status']));

        return redirect()->back()
            ->with('success', 'Auditor decision and remarks recorded.')
            ->with('active_element_id', $file->ppap_element_id)
            ->with('active_file_id', $file->id);
    }

    public function deleteElementFile(PpapElementFile $file)
    {
        $element = $file->ppapElement;
        $ppap = $element?->ppapPackage;
        $this->authorize('upload', $ppap);

        $fileStatus = is_object($file->approval_status) && isset($file->approval_status->value)
            ? $file->approval_status->value
            : (string) $file->approval_status;
        $elStatus = is_object($element?->approval_status) && isset($element->approval_status->value)
            ? $element->approval_status->value
            : (string) $element?->approval_status;

        if ($fileStatus === 'approved' || $elStatus === 'approved') {
            return redirect()->back()->with('error', 'Approved controlled documents are immutable and cannot be deleted.');
        }

        $ppapId = $element ? $element->ppap_package_id : null;
        $file->delete();

        // Clear legacy column if no files left
        if ($element && $element->files()->count() === 0) {
            $element->update(['file_path' => null, 'file_name' => null]);
        }

        $this->auditService->log('deleted', 'PpapElementFile', $file->id, null, 'PPAP Vault Document removed');

        if ($ppapId) {
            return redirect()->route('ppap.show', $ppapId)
                ->with('success', 'Vault document removed.')
                ->with('active_element_id', $element?->id);
        }

        return redirect()->back()
            ->with('success', 'Vault document removed.')
            ->with('active_element_id', $element?->id);
    }

    public function previewElementFile(PpapElement $element)
    {
        $this->authorize('view', $element->ppapPackage);

        // Check multi-file relation first
        $vaultFile = $element->files()->latest()->first();
        $filePath = $vaultFile->file_path ?? $element->file_path;
        $fileName = $vaultFile->file_name ?? $element->file_name;

        return $this->documentStorage->inlinePreview((string) $filePath, (string) ($fileName ?? 'element_' . $element->id . '.pdf'));
    }

    public function previewVaultAttachmentFile(PpapElementFile $file)
    {
        $this->authorize('view', $file->ppapElement->ppapPackage);

        return $this->documentStorage->inlinePreview((string) $file->file_path, (string) ($file->file_name ?? 'file_' . $file->id . '.pdf'));
    }

    public function batchVaultElements(Request $request, PpapPackage $ppap)
    {
        $this->authorize('upload', $ppap);

        $request->validate([
            'uploads' => 'required|array',
            'uploads.*.element_id' => 'required|exists:ppap_elements,id',
            'uploads.*.file' => 'required|file|max:20480',
            'uploads.*.document_tag' => 'nullable|string',
            'uploads.*.expiration_date' => 'nullable|date',
            'uploads.*.status' => 'nullable|string',
            'uploads.*.comments' => 'nullable|string',
        ]);

        $count = 0;
        foreach ($request->input('uploads') as $index => $item) {
            if ($request->hasFile("uploads.{$index}.file")) {
                $element = PpapElement::where('ppap_package_id', $ppap->id)
                    ->where('id', $item['element_id'])
                    ->first();

                if ($element) {
                    $stored = $this->documentStorage->storeControlledFile($request->file("uploads.{$index}.file"), 'ppap_elements');

                    // Single file update
                    $element->update([
                        'file_path' => $stored['path'],
                        'file_name' => $stored['file_name'],
                        'approval_status' => $item['status'] ?? 'submitted',
                        'comments' => $item['comments'] ?? 'Batch vaulted document',
                    ]);

                    // Multi file creation
                    $element->files()->create([
                        'file_path' => $stored['path'],
                        'file_name' => $stored['file_name'],
                        'file_size' => $stored['file_size'],
                        'sha256' => $stored['sha256'],
                        'mime_type' => $stored['mime_type'],
                        'document_tag' => $item['document_tag'] ?? 'General Document',
                        'expiration_date' => $item['expiration_date'] ?? null,
                        'approval_status' => $item['status'] ?? 'submitted',
                        'audit_remarks' => $item['comments'] ?? 'Batch vaulted document',
                        'uploaded_by' => auth()->id(),
                    ]);

                    $count++;
                }
            }
        }

        $this->auditService->log('updated', 'PpapPackage', $ppap->id, null, "Batch vaulted {$count} PPAP elements");

        return redirect()->route('ppap.show', $ppap)->with('success', "Successfully vaulted {$count} quality documents.");
    }

    public function submitPackage(PpapPackage $ppap)
    {
        $this->authorize('upload', $ppap);
        $ppap->update(['status' => 'submitted']);

        $this->auditService->log('submitted', 'PpapPackage', $ppap->id, null, 'PPAP Package submitted for review');

        return redirect()->route('ppap.show', $ppap)->with('success', 'PPAP Package submitted.');
    }
}
