<?php

namespace App\Models;

use App\Enums\PpapStatus;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartBomItem extends Model
{
    use HasFactory, Auditable;

    public const SOURCING_PURCHASED = 'purchased';
    public const SOURCING_IN_HOUSE = 'in_house';
    public const SOURCING_ASSEMBLY = 'assembly';

    protected $fillable = [
        'parent_part_revision_id',
        'child_part_id',
        'child_part_revision_id',
        'quantity',
        'unit',
        'sourcing_type',
        'is_ppap_required',
        'ppap_waiver_reason',
        'sort_order',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'float',
            'is_ppap_required' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function parentRevision(): BelongsTo
    {
        return $this->belongsTo(PartRevision::class, 'parent_part_revision_id');
    }

    public function childPart(): BelongsTo
    {
        return $this->belongsTo(Part::class, 'child_part_id');
    }

    public function childRevision(): BelongsTo
    {
        return $this->belongsTo(PartRevision::class, 'child_part_revision_id');
    }

    /**
     * Resolve the pinned child revision, falling back to the effective or latest revision.
     */
    public function resolvedChildRevision(): ?PartRevision
    {
        if ($this->child_part_revision_id) {
            return $this->childRevision;
        }

        return $this->childPart?->effectiveRevision() ?? $this->childPart?->latestRevision();
    }

    /**
     * Resolve the PPAP package applicable to this BOM node.
     */
    public function resolvedChildPpap(): ?PpapPackage
    {
        $revision = $this->resolvedChildRevision();
        if ($revision) {
            $revPpap = $revision->ppapPackages()->latest('id')->first();
            if ($revPpap) {
                return $revPpap;
            }
        }

        return $this->childPart?->ppapPackages()->latest('id')->first();
    }

    /**
     * Return the normalized PPAP status string for this child node.
     */
    public function childPpapStatus(): string
    {
        $ppap = $this->resolvedChildPpap();
        if (! $ppap) {
            return 'missing';
        }

        return $ppap->status instanceof PpapStatus
            ? $ppap->status->value
            : (string) $ppap->status;
    }

    /**
     * Determine whether this BOM node satisfies release PPAP requirements.
     */
    public function isSatisfied(): bool
    {
        if (! $this->is_ppap_required) {
            return true;
        }

        return in_array($this->childPpapStatus(), ['approved', 'waived'], true);
    }
}
