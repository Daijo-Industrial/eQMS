<?php

namespace App\Enums;

enum RevisionState: string
{
    case DRAFT = 'draft';
    case IN_REVIEW = 'in_review';
    case APPROVED = 'approved';
    case RELEASED = 'released';
    case SUPERSEDED = 'superseded';
    case OBSOLETE = 'obsolete';
    case REVIEW_REQUIRED = 'review_required';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::IN_REVIEW => 'In Review',
            self::APPROVED => 'Approved',
            self::RELEASED => 'Released',
            self::SUPERSEDED => 'Superseded',
            self::OBSOLETE => 'Obsolete',
            self::REVIEW_REQUIRED => 'Review Required',
            self::REJECTED => 'Rejected',
        };
    }

    public function badgeType(): string
    {
        return match ($this) {
            self::DRAFT => 'info',
            self::IN_REVIEW => 'warning',
            self::APPROVED => 'success',
            self::RELEASED => 'success',
            self::SUPERSEDED => 'secondary',
            self::OBSOLETE => 'danger',
            self::REVIEW_REQUIRED => 'warning',
            self::REJECTED => 'danger',
        };
    }

    public function isImmutable(): bool
    {
        return in_array($this, [self::RELEASED, self::SUPERSEDED, self::OBSOLETE], true);
    }
}
