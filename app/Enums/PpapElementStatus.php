<?php

namespace App\Enums;

enum PpapElementStatus: string
{
    case PENDING = 'pending';
    case SUBMITTED = 'submitted';
    case UNDER_REVIEW = 'under_review';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case WAIVED = 'waived';

    public function label(): string
    {
        return match($this) {
            self::PENDING => 'Pending Upload',
            self::SUBMITTED => 'Submitted',
            self::UNDER_REVIEW => 'Under Review',
            self::APPROVED => 'Approved',
            self::REJECTED => 'Rejected',
            self::WAIVED => 'N/A / Waived',
        };
    }

    public function badgeType(): string
    {
        return match($this) {
            self::PENDING => 'info',
            self::SUBMITTED => 'warning',
            self::UNDER_REVIEW => 'warning',
            self::APPROVED => 'success',
            self::REJECTED => 'danger',
            self::WAIVED => 'info',
        };
    }
}
