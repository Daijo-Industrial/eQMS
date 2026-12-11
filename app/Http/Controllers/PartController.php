<?php

namespace App\Http\Controllers;

use App\Enums\RevisionState;
use App\Http\Requests\StorePartRequest;
use App\Http\Requests\UpdatePartRequest;
use App\Models\Approval;
use App\Models\ChangeRequest;
use App\Models\Part;
use App\Models\PartRevision;
use App\Models\Supplier;
use App\Models\Customer;
use App\Models\User;
use App\Notifications\ApprovalRequestedNotification;
use App\Services\ApprovalService;
use App\Services\AuditService;
use App\Services\ReleaseControlService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PartController extends Controller
{
    protected AuditService $auditService;

    protected ApprovalService $approvalService;

    public function __construct(AuditService $auditService, ApprovalService $approvalService)
    {
        $this->auditService = $auditService;
        $this->approvalService = $approvalService;
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $isProductionOnly = $user && $user->hasRole('production') && ! $user->hasAnyRole(['admin', 'engineering', 'quality_engineer']);

        $parts = Part::query()
            ->when($isProductionOnly, function ($query) {
                $query->whereHas('revisions', fn ($q) => $q->where('state', RevisionState::RELEASED->value));
            })
            ->when($request->search, function ($query, $search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('part_number', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('model', 'like', "%{$search}%");
                });
            })
            ->paginate(15);

        $trashedCount = auth()->user()?->isAdmin()
            ? Part::onlyTrashed()->count()
            : 0;

        return view('parts.index', compact('parts', 'trashedCount'));
    }

    public function create()
    {
        $suppliers = Supplier::where('status', 'active')->get();
        $customers = Customer::where('status', 'active')->get();
        return view('parts.create', compact('suppliers', 'customers'));
    }

    public function store(StorePartRequest $request)
    {
        $part = DB::transaction(function () use ($request) {
            $part = Part::create(array_merge($request->validated(), [
                'owner_id' => auth()->id() ?? $request->owner_id ?? null,
            ]));

            PartRevision::create([
                'part_id' => $part->id,
                'revision' => $part->revision ?? 'A.1',
                'state' => RevisionState::DRAFT->value,
                'change_summary' => 'Initial revision',
                'created_by' => auth()->id() ?? $part->owner_id,
            ]);

            // Auto-initialize 18-element AIAG Quality Vault
            $part->primary_ppap_package;

            $this->auditService->log('created', 'Part', $part->id, $part->revision, 'Part created with 18-element Quality Vault', null, null, null, RevisionState::DRAFT->value);

            return $part;
        });

        return redirect()->route('parts.index')->with('success', 'Part created successfully.');
    }

    public function show(Part $part, ReleaseControlService $releaseControlService, \App\Services\DependencyGraphService $dependencyGraph)
    {
        $user = auth()->user();
        $isProductionOnly = $user && $user->hasRole('production') && ! $user->hasAnyRole(['admin', 'engineering', 'quality_engineer']);

        if ($isProductionOnly && ! $part->effectiveRevision()) {
            abort(403, 'Production users may only view parts with an effective released revision.');
        }

        $part->load([
            'supplier',
            'customer',
            'revisions' => fn ($q) => $isProductionOnly ? $q->where('state', RevisionState::RELEASED->value) : $q,
            'drawings',
            'dfmeas',
            'pfmeas',
            'processFlows',
            'controlPlans',
            'workInstructions',
            'ppapPackages.elements',
            'characteristics',
            'usedInBomItems.parentRevision.part',
        ]);

        $latestRevision = $part->revisions->first();
        if ($latestRevision) {
            $latestRevision->initializeApqpGates();
            $latestRevision->load([
                'apqpGates',
                'bomItems.childPart.ppapPackages',
                'bomItems.childRevision.ppapPackages',
            ]);
        }

        $bomReadiness = $latestRevision
            ? $latestRevision->bom_readiness
            : ['total' => 0, 'required' => 0, 'satisfied' => 0, 'blocking' => 0, 'percent' => 100];

        $availableChildParts = Part::query()
            ->where('id', '!=', $part->id)
            ->whereNotIn('status', ['rejected', 'archived'])
            ->orderBy('part_number')
            ->get(['id', 'part_number', 'name', 'revision']);

        $releaseReadiness = $latestRevision
            ? $releaseControlService->canReleaseRevision($latestRevision)
            : ['can_release' => false, 'blockers' => ['No part revision record found.']];

        $structuredBlockers = $latestRevision
            ? $releaseControlService->getStructuredBlockers($latestRevision)
            : [['message' => 'No part revision record found.', 'category' => 'revision', 'action_url' => '#', 'action_label' => 'Create Revision']];

        $dependencyGraph->syncPartChain($part);
        $traceabilityGraph = $dependencyGraph->getDownstreamGraph('Part', $part->id);

        return view('parts.show', compact(
            'part',
            'latestRevision',
            'releaseReadiness',
            'structuredBlockers',
            'traceabilityGraph',
            'bomReadiness',
            'availableChildParts'
        ));
    }

    public function edit(Part $part)
    {
        $statusVal = $part->status?->value ?? (string) $part->status;
        if ($statusVal === 'rejected') {
            return redirect()->route('parts.show', $part)->with('error', 'This part is currently in Rejected status. Click "Re-Open as Draft" to unlock it for editing.');
        }
        if (in_array($statusVal, ['active', 'released'])) {
            return redirect()->route('parts.show', $part)->with('error', 'Released parts cannot be edited directly. Please submit an Engineering Change Request (ECR).');
        }

        $suppliers = Supplier::all();
        $customers = Customer::all();

        return view('parts.edit', compact('part', 'suppliers', 'customers'));
    }

    public function update(UpdatePartRequest $request, Part $part)
    {
        $statusVal = $part->status?->value ?? (string) $part->status;
        if ($statusVal === 'rejected') {
            return redirect()->route('parts.show', $part)->with('error', 'This part is currently in Rejected status. Click "Re-Open as Draft" to unlock it for editing.');
        }
        if (in_array($statusVal, ['active', 'released'])) {
            return redirect()->route('parts.show', $part)->with('error', 'Released parts cannot be edited directly. Please submit an Engineering Change Request (ECR).');
        }

        $part->update($request->validated());

        $this->auditService->log('updated', 'Part', $part->id, $part->revision, 'Part updated');

        return redirect()->route('parts.show', $part)->with('success', 'Part updated successfully.');
    }

    public function destroy(Part $part)
    {
        $user = auth()->user();
        $isAdmin = $user && $user->isAdmin();
        $isInternalEditor = $user && $user->hasAnyRole(['engineering', 'quality_engineer']);
        $statusVal = $part->status instanceof \BackedEnum ? $part->status->value : (string) $part->status;

        if (! $isAdmin && ! ($isInternalEditor && ! $part->effectiveRevision() && in_array($statusVal, ['draft', 'rejected', 'review_required'], true))) {
            return back()->with('error', 'Only draft, review-required, or rejected parts without a released revision can be moved to Trash by non-admin users.');
        }

        $part->delete();

        $this->auditService->log('deleted', 'Part', $part->id, null, 'Part moved to Trash');

        return redirect()->route('parts.index')->with('success', 'Part moved to Trash.');
    }

    public function requestApproval(Part $part)
    {
        if (! in_array($part->status?->value ?? $part->status, ['draft', 'review_required'])) {
            return back()->with('error', 'Only draft or review-required parts can be submitted for approval.');
        }

        $part->update(['status' => 'pending_approval']);

        $approverId = request('approver_id');
        $approver = $approverId ? User::find($approverId) : null;
        if (! $approver) {
            $approver = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'quality_engineer', 'engineering']))
                ->where('id', '!=', auth()->id())
                ->first() ?? User::first();
        }

        $this->approvalService->requestApproval($part, $approver, "Initial Release Approval: {$part->part_number}");
        $this->auditService->log('approval_requested', 'Part', $part->id, null, 'Submitted for initial release approval');

        return back()->with('success', 'Part submitted for approval.');
    }

    public function reopen(Part $part)
    {
        $statusVal = $part->status?->value ?? (string) $part->status;
        if ($statusVal !== 'rejected') {
            return back()->with('error', 'Only rejected parts can be re-opened as draft.');
        }

        $part->update(['status' => 'draft']);
        $this->auditService->log('reopened', 'Part', $part->id, null, 'Re-opened rejected part back to draft state for editing.');

        return back()->with('success', 'Part reset to Draft state. You may now edit and re-submit.');
    }

    // -------------------------------------------------------------------------
    // Admin: Trash Management
    // -------------------------------------------------------------------------

    /**
     * List all soft-deleted parts with their orphan counts.
     */
    public function trash()
    {
        $trashedParts = Part::onlyTrashed()
            ->with([
                'owner',
                'drawings' => fn ($q) => $q->withTrashed(),
                'dfmeas' => fn ($q) => $q->withTrashed(),
                'pfmeas' => fn ($q) => $q->withTrashed(),
                'processFlows' => fn ($q) => $q->withTrashed(),
                'controlPlans' => fn ($q) => $q->withTrashed(),
                'workInstructions' => fn ($q) => $q->withTrashed(),
                'ppapPackages' => fn ($q) => $q->withTrashed(),
                'characteristics' => fn ($q) => $q->withTrashed(),
                'changeRequests' => fn ($q) => $q->withTrashed(),
            ])
            ->latest('deleted_at')
            ->paginate(20);

        return view('parts.trash', compact('trashedParts'));
    }

    /**
     * Admin: Restore a soft-deleted part back to its exact previous state.
     */
    public function restore(int $id)
    {
        $part = Part::onlyTrashed()->with([
            'drawings', 'dfmeas', 'pfmeas', 'processFlows',
            'controlPlans', 'workInstructions', 'ppapPackages',
        ])->findOrFail($id);

        // True Restore (status remains unchanged)
        $part->restore();

        $message = "Part {$part->part_number} restored from trash by admin.";

        // 1. Handle Workflow "Wake Up" for the Part itself
        $statusVal = is_object($part->status) ? $part->status->value : (string) $part->status;

        if ($statusVal === 'pending_approval') {
            $this->wakeUpApprover($part, "Part {$part->part_number}");
            $message .= ' Notification re-sent to part approver.';
        }

        // 2. Handle Workflow "Wake Up" for all linked records
        $linkedCollections = [
            $part->drawings, $part->dfmeas, $part->pfmeas,
            $part->processFlows, $part->controlPlans,
            $part->workInstructions, $part->ppapPackages,
        ];

        $wokenUpCount = 0;
        foreach ($linkedCollections as $collection) {
            foreach ($collection as $record) {
                $recStatus = is_object($record->status) ? $record->status->value : (string) $record->status;
                if ($recStatus === 'pending_approval') {
                    if ($this->wakeUpApprover($record, class_basename($record))) {
                        $wokenUpCount++;
                    }
                }
            }
        }

        if ($wokenUpCount > 0) {
            $message .= " Notifications re-sent for {$wokenUpCount} linked record(s).";
        }

        $this->auditService->log('restored', 'Part', $part->id, null, $message);

        return redirect()->route('admin.parts.trash')
            ->with('success', "Part {$part->part_number} restored to its original state ({$statusVal}).");
    }

    /**
     * Helper to re-trigger the approval notification for a restored entity.
     */
    protected function wakeUpApprover($approvable, $entityName): bool
    {
        $approval = Approval::where('approvable_type', get_class($approvable))
            ->where('approvable_id', $approvable->id)
            ->where('status', 'pending')
            ->first();

        if ($approval && $approval->assignedTo) {
            try {
                $approval->assignedTo->notify(new ApprovalRequestedNotification(
                    "Approval Required (Restored): {$approval->title}",
                    "A previously deleted part has been restored. You have an active approval request for {$entityName}.",
                    $approval->id
                ));

                return true;
            } catch (\Throwable $e) {
                // Ignore mailer errors
            }
        }

        return false;
    }

    /**
     * Admin: Permanently delete a soft-deleted part and all its orphaned records.
     * Requires the admin to confirm by typing the part number in the UI.
     */
    public function purge(Request $request, int $id)
    {
        $part = Part::onlyTrashed()
            ->with([
                'drawings' => fn ($q) => $q->withTrashed(),
                'dfmeas' => fn ($q) => $q->withTrashed(),
                'pfmeas' => fn ($q) => $q->withTrashed(),
                'processFlows' => fn ($q) => $q->withTrashed(),
                'controlPlans' => fn ($q) => $q->withTrashed(),
                'workInstructions' => fn ($q) => $q->withTrashed(),
                'ppapPackages' => fn ($q) => $q->withTrashed(),
                'characteristics' => fn ($q) => $q->withTrashed(),
                'changeRequests' => fn ($q) => $q->withTrashed(),
            ])
            ->findOrFail($id);

        // Server-side confirmation guard
        if ($request->input('confirm_part_number') !== $part->part_number) {
            return back()->with('error', 'Part number confirmation did not match. Purge cancelled.');
        }

        $partNumber = $part->part_number;

        // Collect orphan counts for audit
        $orphanSummary = [
            'drawings' => $part->drawings->count(),
            'dfmeas' => $part->dfmeas->count(),
            'pfmeas' => $part->pfmeas->count(),
            'process_flows' => $part->processFlows->count(),
            'control_plans' => $part->controlPlans->count(),
            'work_instructions' => $part->workInstructions->count(),
            'ppap_packages' => $part->ppapPackages->count(),
            'characteristics' => $part->characteristics->count(),
            'change_requests' => $part->changeRequests->count(),
        ];

        // Force-delete polymorphic ChangeRequests (no SQL cascade for these —
        // they link via affected_entity_type / affected_entity_id, not a FK)
        ChangeRequest::withTrashed()
            ->where('affected_entity_type', Part::class)
            ->where('affected_entity_id', $part->id)
            ->forceDelete();

        // Force-delete the part — SQL ON DELETE CASCADE handles the rest
        // (drawings, dfmeas, pfmeas, process_flows, control_plans,
        //  work_instructions, ppap_packages, characteristics)
        $part->forceDelete();

        $this->auditService->log(
            'purged', 'Part', $id, null,
            "Part {$partNumber} permanently purged by admin. Orphans deleted: ".
            collect($orphanSummary)
                ->filter()
                ->map(fn ($count, $type) => "{$count} {$type}")
                ->join(', ')
        );

        return redirect()->route('admin.parts.trash')
            ->with('success', "Part {$partNumber} and all its linked records have been permanently deleted. The part number is now free to reuse.");
    }

    // -------------------------------------------------------------------------
    // Part Revisions & Production Release Control (R-M01, R-M10)
    // -------------------------------------------------------------------------

    public function storeRevision(Request $request, Part $part)
    {
        $validated = $request->validate([
            'revision' => 'required|string|max:50',
            'change_summary' => 'nullable|string|max:1000',
        ]);

        $exists = $part->revisions()->where('revision', $validated['revision'])->exists();
        if ($exists) {
            return back()->with('error', "Revision {$validated['revision']} already exists for this part.");
        }

        $revision = DB::transaction(function () use ($part, $validated) {
            $rev = PartRevision::create([
                'part_id' => $part->id,
                'revision' => $validated['revision'],
                'state' => RevisionState::DRAFT->value,
                'change_summary' => $validated['change_summary'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $this->auditService->log(
                'revision_created',
                'PartRevision',
                $rev->id,
                $rev->revision,
                $validated['change_summary'] ?? 'New part revision created',
                null,
                ['part_id' => $part->id],
                null,
                RevisionState::DRAFT->value
            );

            return $rev;
        });

        return redirect()->route('parts.show', $part)
            ->with('success', "Revision {$revision->revision} created in Draft state.");
    }

    public function submitRevision(PartRevision $partRevision)
    {
        $state = $partRevision->state instanceof RevisionState ? $partRevision->state->value : (string) $partRevision->state;
        if (! in_array($state, [RevisionState::DRAFT->value, RevisionState::REVIEW_REQUIRED->value], true)) {
            return back()->with('error', 'Only draft or review-required revisions can be submitted for approval.');
        }

        DB::transaction(function () use ($partRevision, $state) {
            $partRevision->update(['state' => RevisionState::IN_REVIEW->value]);

            $approver = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'quality_engineer', 'engineering']))
                ->where('id', '!=', auth()->id())
                ->first() ?? User::first();

            if ($approver) {
                $this->approvalService->requestApproval(
                    $partRevision,
                    $approver,
                    "Part Revision {$partRevision->revision} Approval ({$partRevision->part->part_number})"
                );
            }

            $this->auditService->log(
                'submitted',
                'PartRevision',
                $partRevision->id,
                $partRevision->revision,
                'Part revision submitted for review',
                null,
                null,
                $state,
                RevisionState::IN_REVIEW->value
            );
        });

        return back()->with('success', "Revision {$partRevision->revision} submitted for review.");
    }

    public function releaseRevision(PartRevision $partRevision, ReleaseControlService $releaseControlService)
    {
        try {
            $released = $releaseControlService->releaseRevision($partRevision, auth()->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Revision {$released->revision} released to production.");
    }

    public function compareRevisions(PartRevision $partRevision, PartRevision $otherRevision)
    {
        abort_if($partRevision->part_id !== $otherRevision->part_id, 404);

        return response()->json([
            'part_id' => $partRevision->part_id,
            'base' => $partRevision->only(['id', 'revision', 'state', 'effective_at', 'change_summary', 'created_at']),
            'target' => $otherRevision->only(['id', 'revision', 'state', 'effective_at', 'change_summary', 'created_at']),
        ]);
    }

    public function traceability(Part $part, \App\Services\DependencyGraphService $dependencyGraph)
    {
        $dependencyGraph->syncPartChain($part);
        $graph = $dependencyGraph->getDownstreamGraph('Part', $part->id);

        return response()->json([
            'part_id' => $part->id,
            'part_number' => $part->part_number,
            'downstream' => $graph->values(),
        ]);
    }
}
