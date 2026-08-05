<?php

namespace App\Services;

use App\Models\Approval;
use App\Models\ApprovalHistory;
use App\Models\User;
use App\Notifications\ApprovalRequestedNotification;
use App\Notifications\ApprovalDecidedNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class ApprovalService
{
    protected AuditService $auditService;

    public function __construct(AuditService $auditService)
    {
        $this->auditService = $auditService;
    }

    public function requestApproval(Model $approvable, User $assignedTo, ?string $title = null): Approval
    {
        $approvalTitle = $title ?? "Approval for " . class_basename($approvable);

        $approval = $approvable->approvals()->create([
            'assigned_to' => $assignedTo->id,
            'requested_by' => auth()->id(),
            'status' => 'pending',
            'title' => $approvalTitle,
        ]);

        $this->auditService->log(
            'approval_requested',
            $approvable->getMorphClass(),
            $approvable->id,
            null,
            "Approval requested and assigned to {$assignedTo->name}"
        );

        try {
            $assignedTo->notify(new ApprovalRequestedNotification(
                "Approval Required: {$approvalTitle}",
                "You have been assigned an approval request for " . class_basename($approvable) . " #{$approvable->id}.",
                $approval->id
            ));
        } catch (\Throwable $e) {
            // Ignore if notifications table or mailer isn't active
        }

        return $approval;
    }

    public function approve(Approval $approval, string $comments = '', ?string $reason = null): Approval
    {
        $oldStatus = $approval->status;
        $approval->update(['status' => 'approved']);

        if ($approval->approvable instanceof \App\Models\ChangeRequest) {
            $approval->approvable->update(['status' => 'approved']);
        } elseif ($approval->approvable instanceof \App\Models\Drawing) {
            $approval->approvable->update(['status' => 'active']);
            $approval->approvable->revisions()->latest()->first()?->update([
                'approval_state' => 'approved',
                'status' => 'released',
            ]);
        } elseif ($approval->approvable instanceof \App\Models\Part) {
            $approval->approvable->update(['status' => 'active']);
        } elseif ($approval->approvable instanceof \App\Models\Dfmea) {
            $approval->approvable->update(['status' => 'active']);
            $approval->approvable->revisions()->latest()->first()?->update([
                'approval_state' => 'approved',
                'status' => 'active',
            ]);
        } elseif ($approval->approvable instanceof \App\Models\Pfmea) {
            $approval->approvable->update(['status' => 'active']);
            $approval->approvable->revisions()->latest()->first()?->update([
                'approval_state' => 'approved',
                'status' => 'active',
            ]);
        } elseif (method_exists($approval->approvable, 'update')) {
            $approval->approvable->update(['status' => 'active']);
        }

        ApprovalHistory::create([
            'approval_id' => $approval->id,
            'user_id' => auth()->id(),
            'action' => 'approved',
            'from_status' => $oldStatus,
            'to_status' => 'approved',
            'reason' => $comments,
        ]);

        $this->auditService->log(
            'approved',
            $approval->approvable_type,
            $approval->approvable_id,
            null,
            $reason ?? "Approved with comments: {$comments}"
        );

        if ($approval->requestedBy) {
            try {
                $approval->requestedBy->notify(new ApprovalDecidedNotification(
                    "Approval Approved",
                    "Your request '{$approval->title}' was approved.",
                    'approved'
                ));
            } catch (\Throwable $e) {
                // Ignore
            }
        }

        return $approval;
    }

    public function reject(Approval $approval, string $comments = '', ?string $reason = null): Approval
    {
        $oldStatus = $approval->status;
        $approval->update(['status' => 'rejected']);

        if ($approval->approvable instanceof \App\Models\ChangeRequest) {
            $approval->approvable->update(['status' => 'rejected']);
        } elseif ($approval->approvable instanceof \App\Models\Drawing) {
            $approval->approvable->update(['status' => 'rejected']);
            $approval->approvable->revisions()->latest()->first()?->update([
                'approval_state' => 'rejected',
                'status' => 'rejected',
            ]);
        } elseif ($approval->approvable instanceof \App\Models\Part) {
            $approval->approvable->update(['status' => 'rejected']);
        } elseif ($approval->approvable instanceof \App\Models\Dfmea) {
            $approval->approvable->update(['status' => 'rejected']);
            $approval->approvable->revisions()->latest()->first()?->update([
                'approval_state' => 'rejected',
                'status' => 'rejected',
            ]);
        } elseif ($approval->approvable instanceof \App\Models\Pfmea) {
            $approval->approvable->update(['status' => 'rejected']);
            $approval->approvable->revisions()->latest()->first()?->update([
                'approval_state' => 'rejected',
                'status' => 'rejected',
            ]);
        } elseif (method_exists($approval->approvable, 'update')) {
            $approval->approvable->update(['status' => 'rejected']);
        }

        ApprovalHistory::create([
            'approval_id' => $approval->id,
            'user_id' => auth()->id(),
            'action' => 'rejected',
            'from_status' => $oldStatus,
            'to_status' => 'rejected',
            'reason' => $comments,
        ]);

        $this->auditService->log(
            'rejected',
            $approval->approvable_type,
            $approval->approvable_id,
            null,
            $reason ?? "Rejected with comments: {$comments}"
        );

        if ($approval->requestedBy) {
            try {
                $approval->requestedBy->notify(new ApprovalDecidedNotification(
                    "Approval Rejected",
                    "Your request '{$approval->title}' was rejected. Reason: {$comments}",
                    'rejected'
                ));
            } catch (\Throwable $e) {
                // Ignore
            }
        }

        return $approval;
    }

    public function getPendingForUser(User $user): Collection
    {
        if ($user->isAdmin()) {
            return Approval::where('status', 'pending')
                ->whereHasMorph('approvable', '*')
                ->with(['approvable', 'requestedBy', 'assignedTo'])
                ->get();
        }

        return Approval::where('assigned_to', $user->id)
            ->where('status', 'pending')
            ->whereHasMorph('approvable', '*')
            ->with(['approvable', 'requestedBy', 'assignedTo'])
            ->get();
    }

    public function getAllPending(): LengthAwarePaginator
    {
        return Approval::where('status', 'pending')
            ->whereHasMorph('approvable', '*')
            ->with(['approvable', 'assignedTo', 'requestedBy'])
            ->paginate(15);
    }
}
