<?php

namespace App\Enums;

enum DocumentStatus: string
{
    case DRAFT = 'draft';
    case PENDING_APPROVAL = 'pending_approval';
    case REVIEW_REQUIRED = 'review_required';
    case ACTIVE = 'active';
    case OUTDATED = 'outdated';
    case ARCHIVED = 'archived';

    public function label(): string
    {
        return match($this) {
            self::DRAFT => 'Draft',
            self::PENDING_APPROVAL => 'Pending Approval',
            self::REVIEW_REQUIRED => 'Review Required',
            self::ACTIVE => 'Active / Released',
            self::OUTDATED => 'Outdated',
            self::ARCHIVED => 'Archived',
        };
    }

    public function badgeType(): string
    {
        return match($this) {
            self::DRAFT => 'info',
            self::PENDING_APPROVAL => 'secondary',
            self::REVIEW_REQUIRED => 'warning',
            self::ACTIVE => 'success',
            self::OUTDATED => 'danger',
            self::ARCHIVED => 'danger',
        };
    }
}
