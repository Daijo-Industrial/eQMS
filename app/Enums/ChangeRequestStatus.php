<?php

namespace App\Enums;

enum ChangeRequestStatus: string
{
    case DRAFT = 'draft';
    case PENDING = 'pending';
    case UNDER_REVIEW = 'under_review';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case RESOLVED = 'resolved';

    public function label(): string
    {
        return match($this) {
            self::DRAFT => 'Draft',
            self::PENDING => 'Pending Review',
            self::UNDER_REVIEW => 'Under Review',
            self::APPROVED => 'Approved',
            self::REJECTED => 'Rejected',
            self::RESOLVED => 'Resolved & Implemented',
        };
    }

    public function badgeType(): string
    {
        return match($this) {
            self::DRAFT => 'info',
            self::PENDING => 'warning',
            self::UNDER_REVIEW => 'warning',
            self::APPROVED => 'success',
            self::REJECTED => 'danger',
            self::RESOLVED => 'success',
        };
    }
}
