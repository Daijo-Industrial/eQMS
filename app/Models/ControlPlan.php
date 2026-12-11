<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\HasApprovals;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class ControlPlan
 */
class ControlPlan extends Model
{
    use HasFactory, SoftDeletes, Auditable, HasApprovals;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'title',
        'description',
        'part_id',
        'pfmea_id',
        'process_flow_id',
        'owner_id',
        'revision',
        'type',
        'content',
        'status',
        'effective_date',
        'needs_review',
        'review_reason',
    ];

    public function pfmea(): BelongsTo
    {
        return $this->belongsTo(Pfmea::class);
    }

    public function processFlow(): BelongsTo
    {
        return $this->belongsTo(ProcessFlow::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'content' => 'array',
            'status' => \App\Enums\DocumentStatus::class,
            'needs_review' => 'boolean',
        ];
    }

    /**
     * Get the part relation.
     */
    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    /**
     * Get the owner relation.
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * Get the workInstructions relation.
     */
    public function workInstructions(): HasMany
    {
        return $this->hasMany(WorkInstruction::class);
    }
}
