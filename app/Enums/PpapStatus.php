<?php

namespace App\Enums;

enum PpapStatus: string
{
    case DRAFT = 'draft';
    case IN_PROGRESS = 'in_progress';
    case SUBMITTED = 'submitted';
    case REVIEW_REQUIRED = 'review_required';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return match($this) {
            self::DRAFT => 'Draft',
            self::IN_PROGRESS => 'In Progress',
            self::SUBMITTED => 'Submitted for Review',
            self::REVIEW_REQUIRED => 'Review Required',
            self::APPROVED => 'Approved (PSW Signed)',
            self::REJECTED => 'Rejected',
        };
    }

    public function badgeType(): string
    {
        return match($this) {
            self::DRAFT => 'info',
            self::IN_PROGRESS => 'info',
            self::SUBMITTED => 'warning',
            self::REVIEW_REQUIRED => 'warning',
            self::APPROVED => 'success',
            self::REJECTED => 'danger',
        };
    }
}
