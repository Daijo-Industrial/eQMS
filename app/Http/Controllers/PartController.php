<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePartRequest;
use App\Http\Requests\UpdatePartRequest;
use App\Models\Approval;
use App\Models\ChangeRequest;
use App\Models\Part;
use App\Models\Supplier;
use App\Models\Customer;
use App\Models\User;
use App\Notifications\ApprovalRequestedNotification;
use App\Services\ApprovalService;
use App\Services\AuditService;
use Illuminate\Http\Request;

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
        $parts = Part::query()
            ->when($request->search, function ($query, $search) {
                $query->where('part_number', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%");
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
        $part = Part::create(array_merge($request->validated(), [
            'owner_id' => auth()->id() ?? $request->owner_id ?? null,
        ]));
        
        // Auto-initialize 18-element AIAG Quality Vault
        $vault = $part->primary_ppap_package;

        $this->auditService->log('created', 'Part', $part->id, $part->revision, 'Part created with 18-element Quality Vault');

        return redirect()->route('parts.index')->with('success', 'Part created successfully.');
    }

    public function show(Part $part)
    {
        $part->load(['supplier', 'customer', 'drawings', 'dfmeas', 'pfmeas', 'processFlows', 'controlPlans', 'workInstructions', 'ppapPackages', 'characteristics']);

        return view('parts.show', compact('part'));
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
        $part->delete();

        $this->auditService->log('deleted', 'Part', $part->id, null, 'Part deleted');

        return redirect()->route('parts.index')->with('success', 'Part deleted successfully.');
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
}
