<?php

namespace App\Policies;

use App\Models\PpapPackage;
use App\Models\User;

class PpapPackagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->hasAnyRole(['engineering', 'quality_engineer', 'supplier']);
    }

    public function view(User $user, PpapPackage $ppapPackage): bool
    {
        if ($user->isAdmin() || $user->hasAnyRole(['engineering', 'quality_engineer'])) {
            return true;
        }

        if ($user->hasRole('supplier')) {
            if (! $user->supplier_id) {
                return false;
            }

            $packageSupplierId = $ppapPackage->supplier_id ?? $ppapPackage->part?->supplier_id;

            return (int) $packageSupplierId === (int) $user->supplier_id;
        }

        return false;
    }

    public function upload(User $user, PpapPackage $ppapPackage): bool
    {
        return $this->view($user, $ppapPackage);
    }

    public function review(User $user, PpapPackage $ppapPackage): bool
    {
        return $user->isAdmin() || $user->hasRole('quality_engineer');
    }
}
