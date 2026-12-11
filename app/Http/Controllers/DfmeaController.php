<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesCoreToolLifecycle;
use App\Models\Dfmea;
use App\Models\Part;
use App\Http\Requests\StoreDfmeaRequest;
use App\Services\AuditService;
use App\Services\WorkflowEngine;
use Illuminate\Http\Request;

class DfmeaController extends Controller
{
    use ManagesCoreToolLifecycle;

    protected AuditService $auditService;
    protected WorkflowEngine $workflowEngine;
    protected \App\Services\ApprovalService $approvalService;

    public function __construct(
        AuditService $auditService, 
        WorkflowEngine $workflowEngine,
        \App\Services\ApprovalService $approvalService
    ) {
        $this->auditService = $auditService;
        $this->workflowEngine = $workflowEngine;
        $this->approvalService = $approvalService;
    }

    public function index()
    {
        $dfmeas = Dfmea::with(['part', 'revisions'])->paginate(15);
        return view('dfmea.index', compact('dfmeas'));
    }

    public function create(Request $request)
    {
        $parts = Part::whereNotIn('status', ['rejected', 'archived'])->with(['dfmeas.revisions', 'drawings'])->get();

        $partsMetadata = [];
        foreach ($parts as $part) {
            $existingDfmea = $part->dfmeas->first();
            $latestRev = $existingDfmea?->revisions?->last();

            $drawingsList = $part->drawings->map(function($d) {
                return [
                    'id' => $d->id,
                    'drawing_number' => $d->drawing_number,
                    'title' => $d->title,
                    'revision' => $d->revision ?? 'A.1',
                ];
            })->values()->toArray();

            $partsMetadata[$part->id] = [
                'id' => $part->id,
                'part_number' => $part->part_number,
                'name' => $part->name,
                'status' => $part->status?->value ?? (string) $part->status,
                'has_active_dfmea' => (bool) $existingDfmea,
                'existing_dfmea_id' => $existingDfmea?->id,
                'existing_dfmea_code' => $existingDfmea ? ($existingDfmea->document_number ?? ('DFMEA-' . str_pad($existingDfmea->id, 4, '0', STR_PAD_LEFT))) : null,
                'existing_dfmea_rev' => $latestRev?->revision ?? 'A.1',
                'drawings' => $drawingsList,
            ];
        }

        $selectedPartId = $request->query('part_id');
        $selectedPart = $selectedPartId ? $parts->firstWhere('id', $selectedPartId) : null;
        $defaultNumber = $selectedPart ? "DFMEA-{$selectedPart->part_number}" : '';
        $defaultTitle = $selectedPart ? "DFMEA: {$selectedPart->name} ({$selectedPart->part_number})" : '';
        $defaultDescription = $selectedPart ? "Design Failure Mode and Effects Analysis (DFMEA) for Part {$selectedPart->part_number}" : '';
        $defaultRevision = 'A.1';

        return view('dfmea.create', compact('parts', 'partsMetadata', 'selectedPartId', 'defaultNumber', 'defaultTitle', 'defaultDescription', 'defaultRevision'));
    }

    public function store(StoreDfmeaRequest $request)
    {
        $part = Part::with(['dfmeas', 'drawings'])->findOrFail($request->part_id);

        // Enforce: Block creation if single-drawing part already has an established DFMEA
        $existingDfmea = $part->dfmeas->first();
        if ($existingDfmea && $part->drawings->count() <= 1 && !$request->filled('drawing_id')) {
            return redirect()->route('dfmea.show', $existingDfmea)->with('error', "Creation blocked: Part {$part->part_number} already has an established DFMEA ({$existingDfmea->document_number}). Please review the existing DFMEA or submit an Engineering Change Request (ECR).");
        }
        
        $number = $request->input('number') ?: "DFMEA-{$part->part_number}";
        $title = $request->input('title') ?: "DFMEA: {$part->name} ({$part->part_number})";
        $revision = $request->input('revision') ?: "A.1";
        $description = $request->input('description') ?: "Design Failure Mode and Effects Analysis (DFMEA) for Part {$part->part_number}";
        $drawingId = $request->input('drawing_id') ?: ($part->drawings->first()?->id);

        $dfmea = Dfmea::create([
            'part_id' => $part->id,
            'drawing_id' => $drawingId,
            'number' => $number,
            'title' => $title,
            'description' => $description,
            'revision' => $revision,
            'owner_id' => auth()->id(),
            'status' => 'draft',
        ]);

        $this->auditService->log('created', 'Dfmea', $dfmea->id, $revision, 'DFMEA created');

        return redirect()->route('dfmea.show', $dfmea)->with('success', 'DFMEA created successfully.');
    }

    public function show(Dfmea $dfmea)
    {
        $dfmea->load([
            'part.drawings',
            'part.dfmeas',
            'part.pfmeas',
            'part.processFlows',
            'part.controlPlans',
            'part.workInstructions',
            'part.ppapPackages',
            'drawing',
            'owner',
            'revisions.reviewedBy'
        ]);
        return view('dfmea.show', compact('dfmea'));
    }

    public function edit(Dfmea $dfmea)
    {
        return view('dfmea.edit', compact('dfmea'));
    }

    public function update(Request $request, Dfmea $dfmea)
    {
        if ($this->isCoreToolLocked($dfmea)) {
            return back()->with('error', 'Active or approved DFMEAs cannot be edited directly. Submit an ECR or reopen a rejected record.');
        }

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'number' => 'nullable|string|max:100',
            'description' => 'nullable|string',
        ]);

        $dfmea->update($data);
        $this->auditService->log('updated', 'Dfmea', $dfmea->id, null, 'DFMEA updated');

        return redirect()->route('dfmea.show', $dfmea)->with('success', 'DFMEA updated successfully.');
    }

    public function destroy(Dfmea $dfmea)
    {
        if ($this->isCoreToolLocked($dfmea)) {
            return back()->with('error', 'Active or approved DFMEAs cannot be deleted directly.');
        }

        $this->auditService->log('deleted', 'Dfmea', $dfmea->id, null, 'DFMEA deleted');
        $dfmea->delete();

        return redirect()->route('dfmea.index')->with('success', 'DFMEA deleted.');
    }

    public function addRevision(Dfmea $dfmea)
    {
        return view('dfmea.revisions.create', compact('dfmea'));
    }

    public function storeRevision(Request $request, Dfmea $dfmea)
    {
        $data = $request->validate([
            'revision' => 'required|string|max:10',
            'failure_mode' => 'nullable|string',
            'cause' => 'nullable|string',
            'effect' => 'nullable|string',
            'severity' => 'required|integer|min:1|max:10',
            'occurrence' => 'required|integer|min:1|max:10',
            'detection' => 'required|integer|min:1|max:10',
            'recommended_actions' => 'nullable|string',
            'changes' => 'nullable|string',
        ]);
        
        $s = (int)$request->input('severity', 1);
        $o = (int)$request->input('occurrence', 1);
        $d = (int)$request->input('detection', 1);
        $rpn = $s * $o * $d;

        $dfmea->revisions()->create([
            'revision' => $data['revision'],
            'severity' => $s,
            'occurrence' => $o,
            'detection' => $d,
            'rpn' => $rpn,
            'content' => [
                'failure_mode' => $request->input('failure_mode') ?? 'Design Risk Analysis',
                'cause' => $request->input('cause') ?? '',
                'effect' => $request->input('effect') ?? '',
            ],
            'recommended_actions' => $request->input('recommended_actions') ?? $request->input('changes') ?? 'Initial design risk evaluation',
            'reviewed_by' => auth()->id(),
            'status' => 'draft',
            'approval_state' => 'pending'
        ]);

        $dfmea->update(['status' => 'review_required']);
        
        $this->auditService->log('revision_added', 'Dfmea', $dfmea->id, $data['revision'], 'DFMEA revision added with RPN: ' . $rpn);
        $this->workflowEngine->trigger('Dfmea', 'updated', $dfmea);

        return redirect()->route('dfmea.show', $dfmea)->with('success', 'DFMEA Risk Revision added with RPN score ' . $rpn . '.');
    }

    public function requestApproval(Dfmea $dfmea)
    {
        $statusVal = is_object($dfmea->status) ? $dfmea->status->value : (string) $dfmea->status;
        if (!in_array($statusVal, ['draft', 'review_required', 'rejected'])) {
            return back()->with('error', 'Only draft, review-required, or rejected DFMEAs can be submitted for approval.');
        }

        if ($dfmea->revisions()->count() === 0) {
            return back()->with('error', 'Cannot submit DFMEA for approval without at least one risk analysis revision.');
        }

        $approver = \App\Models\User::whereHas('roles', fn($q) => $q->whereIn('name', ['admin', 'quality_engineer', 'engineering']))
            ->where('id', '!=', auth()->id())
            ->first() ?? auth()->user();

        $dfmea->update(['status' => 'pending_approval']);
        $dfmea->revisions()->latest()->first()?->update(['approval_state' => 'pending']);

        $this->approvalService->requestApproval($dfmea, $approver, "DFMEA Approval: {$dfmea->document_number}");
        $this->workflowEngine->trigger('Dfmea', 'submitted', $dfmea);

        return redirect()->route('dfmea.show', $dfmea)->with('success', 'DFMEA successfully submitted for approval.');
    }
}
