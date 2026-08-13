<?php

namespace App\Http\Controllers;

use App\Models\PpapPackage;
use App\Models\PpapElement;
use App\Models\PpapElementFile;
use App\Models\Part;
use App\Models\Supplier;
use App\Http\Requests\StorePpapPackageRequest;
use App\Http\Requests\StorePpapElementRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Services\AuditService;
use App\Services\WorkflowEngine;

class PpapPackageController extends Controller
{
    protected AuditService $auditService;
    protected WorkflowEngine $workflowEngine;

    public function __construct(AuditService $auditService, WorkflowEngine $workflowEngine)
    {
        $this->auditService = $auditService;
        $this->workflowEngine = $workflowEngine;
    }

    public function index(Request $request)
    {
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
        $parts = Part::whereNotIn('status', ['rejected', 'archived'])->get();
        $suppliers = Supplier::all();
        return view('ppap.create', compact('parts', 'suppliers'));
    }

    public function store(StorePpapPackageRequest $request)
    {
        $ppap = PpapPackage::create(array_merge($request->validated(), [
            'owner_id' => auth()->id() ?? $request->owner_id ?? null,
            'status' => 'draft',
        ]));
        
        $standardElements = [
            'Design Records',
            'Engineering Change Documents',
            'Customer Engineering Approval',
            'Design Failure Mode and Effects Analysis (DFMEA)',
            'Process Flow Diagram',
            'Process Failure Mode and Effects Analysis (PFMEA)',
            'Control Plan',
            'Measurement System Analysis (MSA) Studies',
            'Dimensional Results',
            'Records of Material / Performance Test Results',
            'Initial Process Studies (Capability Studies)',
            'Qualified Laboratory Documentation',
            'Appearance Approval Report (AAR)',
            'Sample Production Parts',
            'Master Sample',
            'Checking Aids',
            'Customer Specific Requirements',
            'Part Submission Warrant (PSW)'
        ];

        foreach ($standardElements as $index => $elementName) {
            $ppap->elements()->create([
                'element_type' => 'element_' . ($index + 1),
                'element_name' => $elementName,
                'approval_status' => 'pending'
            ]);
        }

        $this->auditService->log('created', 'PpapPackage', $ppap->id, null, 'PPAP Package created with 18 standard elements');

        return redirect()->route('ppap.show', $ppap)->with('success', 'PPAP Quality Vault initialized.');
    }

    public function show(PpapPackage $ppap)
    {
        $ppap->load([
            'part.drawings', 
            'part.dfmeas', 
            'part.pfmeas', 
            'part.processFlows', 
            'part.controlPlans', 
            'part.workInstructions', 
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
        $ppap->update($request->validate(['level' => 'required|in:1,2,3,4,5']));
        return redirect()->route('ppap.show', $ppap)->with('success', 'PPAP Package updated.');
    }

    public function destroy(PpapPackage $ppap)
    {
        $ppap->delete();
        return redirect()->route('ppap.index')->with('success', 'PPAP Package deleted.');
    }

    public function manageElements(PpapPackage $ppap)
    {
        $ppap->load('elements.files');
        return view('ppap.elements', compact('ppap'));
    }

    public function updateElement(StorePpapElementRequest $request, PpapPackage $ppap, PpapElement $element)
    {
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $path = $file->store('ppap_elements', 'public');
            
            // Legacy single-file fields update
            $element->file_path = $path;
            $element->file_name = $file->getClientOriginalName();

            // Multi-file attachment creation
            $element->files()->create([
                'file_path' => $path,
                'file_name' => $file->getClientOriginalName(),
                'file_size' => $file->getSize(),
                'document_tag' => $request->input('document_tag') ?? 'General Document',
                'expiration_date' => $request->input('expiration_date'),
                'uploaded_by' => auth()->id(),
            ]);
        }

        $element->update([
            'approval_status' => $request->status ?? $request->approval_status ?? 'pending',
            'comments' => $request->comments
        ]);

        $this->auditService->log('updated', 'PpapElement', $element->id, null, 'PPAP Element updated: ' . $element->element_name);

        return redirect()->route('ppap.show', $ppap)->with('success', 'PPAP Element updated successfully.');
    }

    public function deleteElementFile(PpapElementFile $file)
    {
        $element = $file->ppapElement;
        $ppapId = $element->ppap_package_id;

        if (Storage::disk('public')->exists($file->file_path)) {
            Storage::disk('public')->delete($file->file_path);
        }

        $file->delete();

        // Clear legacy column if no files left
        if ($element->files()->count() === 0) {
            $element->update(['file_path' => null, 'file_name' => null]);
        }

        $this->auditService->log('deleted', 'PpapElementFile', $file->id, null, 'PPAP Vault Document removed');

        return redirect()->route('ppap.show', $ppapId)->with('success', 'Vault document removed.');
    }

    public function previewElementFile(PpapElement $element)
    {
        // Check multi-file relation first
        $vaultFile = $element->files()->latest()->first();
        $filePath = $vaultFile->file_path ?? $element->file_path;
        $fileName = $vaultFile->file_name ?? $element->file_name;

        if (!$filePath || !Storage::disk('public')->exists($filePath)) {
            abort(404, 'PPAP element vault file not found.');
        }

        $path = Storage::disk('public')->path($filePath);
        $mimeType = Storage::disk('public')->mimeType($filePath);

        return response()->file($path, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . ($fileName ?? 'element_' . $element->id . '.pdf') . '"'
        ]);
    }

    public function previewVaultAttachmentFile(PpapElementFile $file)
    {
        if (!$file->file_path || !Storage::disk('public')->exists($file->file_path)) {
            abort(404, 'PPAP element vault file not found.');
        }

        $path = Storage::disk('public')->path($file->file_path);
        $mimeType = Storage::disk('public')->mimeType($file->file_path);

        return response()->file($path, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . ($file->file_name ?? 'file_' . $file->id . '.pdf') . '"'
        ]);
    }

    public function batchVaultElements(Request $request, PpapPackage $ppap)
    {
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
                $file = $request->file("uploads.{$index}.file");
                $element = PpapElement::where('ppap_package_id', $ppap->id)
                    ->where('id', $item['element_id'])
                    ->first();

                if ($element) {
                    $path = $file->store('ppap_elements', 'public');
                    
                    // Single file update
                    $element->update([
                        'file_path' => $path,
                        'file_name' => $file->getClientOriginalName(),
                        'approval_status' => $item['status'] ?? 'submitted',
                        'comments' => $item['comments'] ?? 'Batch vaulted document',
                    ]);

                    // Multi file creation
                    $element->files()->create([
                        'file_path' => $path,
                        'file_name' => $file->getClientOriginalName(),
                        'file_size' => $file->getSize(),
                        'document_tag' => $item['document_tag'] ?? 'General Document',
                        'expiration_date' => $item['expiration_date'] ?? null,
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
        $ppap->update(['status' => 'submitted']);
        
        $this->auditService->log('submitted', 'PpapPackage', $ppap->id, null, 'PPAP Package submitted for review');
        
        return redirect()->route('ppap.show', $ppap)->with('success', 'PPAP Package submitted.');
    }
}
