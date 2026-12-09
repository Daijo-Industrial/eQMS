<?php

namespace App\Policies;

use App\Models\SupplierSubmission;
use App\Models\User;

class SupplierSubmissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->hasAnyRole(['engineering', 'quality_engineer', 'supplier']);
    }

    public function view(User $user, SupplierSubmission $submission): bool
    {
        if ($user->isAdmin() || $user->hasAnyRole(['engineering', 'quality_engineer'])) {
            return true;
        }

        if ($user->hasRole('supplier')) {
            return $user->supplier_id && (int) $submission->supplier_id === (int) $user->supplier_id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasRole('supplier') && (bool) $user->supplier_id;
    }

    public function review(User $user, SupplierSubmission $submission): bool
    {
        return $user->isAdmin() || $user->hasRole('quality_engineer');
    }
}
