<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreChangeRequestRequest;
use App\Models\ChangeRequest;
use App\Models\Customer;
use App\Models\Drawing;
use App\Models\Part;
use App\Services\AuditService;
use App\Services\ChangeRequestService;
use App\Services\EcnImportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChangeRequestController extends Controller
{
    protected ChangeRequestService $changeRequestService;

    protected AuditService $auditService;

    public function __construct(ChangeRequestService $changeRequestService, AuditService $auditService)
    {
        $this->changeRequestService = $changeRequestService;
        $this->auditService = $auditService;
    }

    public function index()
    {
        $changeRequests = ChangeRequest::with(['affected', 'initiator', 'customer'])->latest()->paginate(15);

        return view('change-requests.index', compact('changeRequests'));
    }

    /**
     * ECN Logbook Matrix View
     */
    public function logbook(Request $request)
    {
        $query = ChangeRequest::with(['affected', 'customer', 'initiator']);

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        if ($request->filled('change_nature')) {
            $query->where('change_nature', $request->change_nature);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('customer_eo_number', 'like', "%{$search}%")
                  ->orWhere('before_condition', 'like', "%{$search}%")
                  ->orWhere('after_condition', 'like', "%{$search}%")
                  ->orWhereHasMorph('affected', [Part::class], function ($partQuery) use ($search) {
                      $partQuery->where('part_number', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%");
                  });
            });
        }

        $changeRequests = $query->latest('effective_date')->paginate(25)->withQueryString();
        $customers = Customer::where('status', 'active')->get();

        $stats = [
            'total' => ChangeRequest::count(),
            'permanent' => ChangeRequest::where('change_nature', 'permanent')->count(),
            'temporary' => ChangeRequest::where('change_nature', 'temporary')->count(),
            'customer_app_needed' => ChangeRequest::where('customer_approval_required', true)->count(),
        ];

        return view('change-requests.logbook', compact('changeRequests', 'customers', 'stats'));
    }

    /**
     * 1-Click Excel Importer for ECN Logbook
     */
    public function importLogbook(Request $request, EcnImportService $importer)
    {
        $request->validate([
            'file' => 'required|file|max:20480',
        ]);

        $file = $request->file('file');
        $tempPath = $file->getRealPath();

        try {
            $res = $importer->importFromFile($tempPath, auth()->id());

            return redirect()->route('change-requests.logbook')
                ->with('success', "Import complete: {$res['imported']} new ECN records imported and {$res['updated']} updated (Total: {$res['total']}).");
        } catch (\Throwable $e) {
            return redirect()->route('change-requests.logbook')
                ->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    /**
     * Export ECN Logbook to CSV / Audit Report
     */
    public function exportLogbook(Request $request): StreamedResponse
    {
        $query = ChangeRequest::with(['affected', 'customer', 'initiator']);

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        $records = $query->latest('effective_date')->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="ECN_Logbook_' . date('Ymd_His') . '.csv"',
        ];

        $callback = function () use ($records) {
            $handle = fopen('php://output', 'w');
            
            // CSV Header Row
            fputcsv($handle, [
                'NO',
                'PART NO',
                'PART NAME',
                'CUSTOMER',
                'INFORMATION DATE',
                'DOCUMENT REVISION / EO',
                'TRAINING DATE',
                'CHANGE DATE',
                'CHANGE CONTENTS / TITLE',
                'BEFORE CONDITION',
                'AFTER CONDITION',
                'CHANGE NATURE',
                'TEMP LOT QUANTITY / DATES',
                'CUSTOMER APPROVAL NEED',
                'CUSTOMER APPROVED',
                'STATUS',
                'REMARKS'
            ]);

            foreach ($records as $idx => $r) {
                $partNo = $r->affected instanceof Part ? $r->affected->part_number : ($r->affected instanceof Drawing ? $r->affected->drawing_number : 'N/A');
                $partName = $r->affected instanceof Part ? $r->affected->name : ($r->affected instanceof Drawing ? $r->affected->title : 'N/A');

                fputcsv($handle, [
                    $idx + 1,
                    $partNo,
                    $partName,
                    $r->customer->name ?? 'General',
                    $r->information_date ? $r->information_date->format('Y-m-d') : '',
                    $r->customer_eo_number ?? $r->document_revision ?? '',
                    $r->training_date ? $r->training_date->format('Y-m-d') : '',
                    $r->effective_date ? $r->effective_date->format('Y-m-d') : '',
                    $r->title,
                    $r->before_condition ?? '',
                    $r->after_condition ?? '',
                    ucfirst($r->change_nature ?? 'Permanent'),
                    $r->temp_lot_quantity ?? ($r->temp_start_date ? $r->temp_start_date->format('Y-m-d') . ' to ' . ($r->temp_end_date ? $r->temp_end_date->format('Y-m-d') : 'TBA') : ''),
                    $r->customer_approval_required ? 'NEED' : 'NO NEED',
                    $r->customer_approved ? 'YES' : 'PENDING',
                    ucfirst($r->status->value ?? (string)$r->status),
                    $r->remarks ?? $r->resolution ?? ''
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function create()
    {
        $nextCrNumber = ChangeRequest::generateNextCrNumber();
        $parts = Part::with('customer')->whereIn('status', ['active', 'released', 'review_required'])->get();
        $drawings = Drawing::with('part.customer')->whereIn('status', ['active', 'released', 'review_required'])->get();

        return view('change-requests.create', compact('parts', 'drawings', 'nextCrNumber'));
    }

    public function store(StoreChangeRequestRequest $request)
    {
        $changeRequest = $this->changeRequestService->create($request->validated());

        return redirect()->route('change-requests.show', $changeRequest)->with('success', 'Engineering Change Request created.');
    }

    public function show(ChangeRequest $changeRequest)
    {
        $changeRequest->load(['approvals.assignedTo', 'approvals.requestedBy', 'approvals.histories', 'affected', 'initiator', 'customer']);
        $impacts = $this->changeRequestService->analyzeImpact($changeRequest);

        return view('change-requests.show', compact('changeRequest', 'impacts'));
    }

    public function edit(ChangeRequest $changeRequest)
    {
        $parts = Part::with('customer')->all();
        $drawings = Drawing::with('part.customer')->all();
        $customers = Customer::where('status', 'active')->get();

        return view('change-requests.edit', compact('changeRequest', 'parts', 'drawings', 'customers'));
    }

    public function update(Request $request, ChangeRequest $changeRequest)
    {
        $validated = $request->validate([
            'cr_number' => 'required|string|max:100|unique:change_requests,cr_number,' . $changeRequest->id,
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'before_condition' => 'nullable|string',
            'after_condition' => 'nullable|string',
            'priority' => 'required|in:low,medium,high,critical',
            'change_type' => 'nullable|string|max:100',
            'category_4m' => 'nullable|in:material,machine,method,man,other',
            'change_nature' => 'nullable|in:permanent,temporary',
            'temp_start_date' => 'nullable|date',
            'temp_end_date' => 'nullable|date',
            'temp_lot_quantity' => 'nullable|string|max:100',
            'customer_id' => 'nullable|exists:customers,id',
            'customer_eo_number' => 'nullable|string|max:100',
            'information_date' => 'nullable|date',
            'training_date' => 'nullable|date',
            'effective_date' => 'nullable|date',
            'customer_notified' => 'nullable|boolean',
            'customer_approval_required' => 'nullable|boolean',
            'customer_approved' => 'nullable|boolean',
            'document_revision' => 'nullable|string|max:100',
            'remarks' => 'nullable|string',
        ]);

        $changeRequest->update($validated);

        $this->auditService->log('updated', 'ChangeRequest', $changeRequest->id, null, 'Change Request details updated');

        return redirect()->route('change-requests.show', $changeRequest)->with('success', 'Change Request updated.');
    }

    public function destroy(ChangeRequest $changeRequest)
    {
        $changeRequest->delete();

        return redirect()->route('change-requests.index')->with('success', 'Change Request deleted.');
    }

    public function resolve(Request $request, ChangeRequest $changeRequest)
    {
        $request->validate(['resolution' => 'required|string']);

        $this->changeRequestService->resolve($changeRequest, $request->resolution);

        return redirect()->route('change-requests.show', $changeRequest)->with('success', 'Change Request resolved.');
    }
}
