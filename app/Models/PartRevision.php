<?php

namespace App\Models;

use App\Enums\RevisionState;
use App\Traits\Auditable;
use App\Traits\HasApprovals;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PartRevision extends Model
{
    use HasFactory, Auditable, HasApprovals;

    protected $fillable = [
        'part_id',
        'revision',
        'state',
        'effective_at',
        'released_by',
        'superseded_by_id',
        'change_summary',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'state' => RevisionState::class,
            'effective_at' => 'datetime',
        ];
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function releasedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by');
    }

    public function supersededBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'superseded_by_id');
    }

    public function ppapPackages(): HasMany
    {
        return $this->hasMany(PpapPackage::class);
    }

    public function apqpGates(): HasMany
    {
        return $this->hasMany(ApqpGateProgress::class)->orderBy('gate_number');
    }

    public function initializeApqpGates(): void
    {
        foreach (ApqpGateProgress::STANDARD_GATES as $num => $name) {
            ApqpGateProgress::firstOrCreate(
                ['part_revision_id' => $this->id, 'gate_number' => $num],
                ['gate_name' => $name, 'status' => 'pending']
            );
        }
    }

    public function isImmutable(): bool
    {
        $state = $this->state instanceof RevisionState
            ? $this->state
            : RevisionState::tryFrom((string) $this->state);

        return $state?->isImmutable() ?? false;
    }

    public function isReleased(): bool
    {
        $state = $this->state instanceof RevisionState
            ? $this->state->value
            : (string) $this->state;

        return $state === RevisionState::RELEASED->value;
    }
}
