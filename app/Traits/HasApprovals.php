<?php

namespace App\Traits;

use App\Models\Approval;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasApprovals
{
    public function approvals(): MorphMany
    {
        return $this->morphMany(Approval::class, 'approvable');
    }

    public function latestApproval()
    {
        return $this->approvals()->latest()->first();
    }

    public function isPendingApproval(): bool
    {
        $latest = $this->latestApproval();
        return $latest && $latest->status === 'pending';
    }

    public function isApproved(): bool
    {
        $latest = $this->latestApproval();
        return $latest && $latest->status === 'approved';
    }
}
