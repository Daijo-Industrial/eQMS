<?php

namespace App\Enums;

enum PartStatus: string
{
    case DRAFT = 'draft';
    case PENDING_APPROVAL = 'pending_approval';
    case REVIEW_REQUIRED = 'review_required';
    case ACTIVE = 'active';
    case ARCHIVED = 'archived';

    public function label(): string
    {
        return match($this) {
            self::DRAFT => 'Draft (NPD)',
            self::PENDING_APPROVAL => 'Pending Approval',
            self::REVIEW_REQUIRED => 'Review Required',
            self::ACTIVE => 'Active (Production)',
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
            self::ARCHIVED => 'danger',
        };
    }
}
