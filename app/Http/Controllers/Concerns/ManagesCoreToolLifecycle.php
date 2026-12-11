<?php

namespace App\Http\Controllers\Concerns;

use App\Models\User;
use App\Services\ApprovalService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;

trait ManagesCoreToolLifecycle
{
    /**
     * Determine whether a Core Tool record is locked from direct edits/deletes.
     */
    protected function isCoreToolLocked(Model $record): bool
    {
        $user = auth()->user();
        if ($user && $user->isAdmin()) {
            return false;
        }

        $status = $record->status ?? null;
        $statusVal = $status instanceof \BackedEnum ? $status->value : (string) $status;

        return in_array($statusVal, ['active', 'approved', 'released'], true);
    }

    /**
     * Submit a draft/review-required Core Tool record for approval.
     */
    protected function submitCoreToolForApproval(Model $record, string $entityType, string $label): RedirectResponse
    {
        $status = $record->status ?? null;
        $statusVal = $status instanceof \BackedEnum ? $status->value : (string) $status;

        if (! in_array($statusVal, ['draft', 'review_required'], true)) {
            return back()->with('error', "Only draft or review-required {$label} records can be submitted for approval.");
        }

        $record->update(['status' => 'pending_approval']);

        $approver = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'quality_engineer', 'engineering']))
            ->where('id', '!=', auth()->id())
            ->first() ?? User::first();

        if ($approver) {
            app(ApprovalService::class)->requestApproval($record, $approver, "Approval Request: {$label}");
        }

        $this->auditService->log('approval_requested', $entityType, $record->id, null, "Submitted {$label} for approval");

        return back()->with('success', "{$label} submitted for approval.");
    }

    /**
     * Re-open a rejected Core Tool record back to draft status.
     */
    protected function reopenCoreTool(Model $record, string $entityType, string $label): RedirectResponse
    {
        $status = $record->status ?? null;
        $statusVal = $status instanceof \BackedEnum ? $status->value : (string) $status;

        if ($statusVal !== 'rejected') {
            return back()->with('error', "Only rejected {$label} records can be reopened as draft.");
        }

        $record->update(['status' => 'draft']);
        $this->auditService->log('reopened', $entityType, $record->id, null, "Reopened rejected {$label} as draft");

        return back()->with('success', "{$label} reopened as draft.");
    }
}
