<?php

namespace App\Services;

use App\Models\Approval;
use App\Models\ApprovalHistory;
use App\Models\User;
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
        $approval = $approvable->approvals()->create([
            'assigned_to' => $assignedTo->id,
            'requested_by' => auth()->id(),
            'status' => 'pending',
            'title' => $title ?? "Approval for " . class_basename($approvable),
        ]);

        $this->auditService->log(
            'approval_requested',
            $approvable->getMorphClass(),
            $approvable->id,
            null,
            "Approval requested and assigned to {$assignedTo->name}"
        );

        return $approval;
    }

    public function approve(Approval $approval, string $comments = '', ?string $reason = null): Approval
    {
        $approval->update(['status' => 'approved']);

        ApprovalHistory::create([
            'approval_id' => $approval->id,
            'user_id' => auth()->id(),
            'action' => 'approved',
            'comments' => $comments,
        ]);

        $this->auditService->log(
            'approved',
            $approval->approvable_type,
            $approval->approvable_id,
            null,
            $reason ?? "Approved with comments: {$comments}"
        );

        return $approval;
    }

    public function reject(Approval $approval, string $comments = '', ?string $reason = null): Approval
    {
        $approval->update(['status' => 'rejected']);

        ApprovalHistory::create([
            'approval_id' => $approval->id,
            'user_id' => auth()->id(),
            'action' => 'rejected',
            'comments' => $comments,
        ]);

        $this->auditService->log(
            'rejected',
            $approval->approvable_type,
            $approval->approvable_id,
            null,
            $reason ?? "Rejected with comments: {$comments}"
        );

        return $approval;
    }

    public function getPendingForUser(User $user): Collection
    {
        return Approval::where('assigned_to', $user->id)
            ->where('status', 'pending')
            ->with(['approvable', 'requester'])
            ->get();
    }

    public function getAllPending(): LengthAwarePaginator
    {
        return Approval::where('status', 'pending')
            ->with(['approvable', 'assignedUser', 'requester'])
            ->paginate(15);
    }
}
