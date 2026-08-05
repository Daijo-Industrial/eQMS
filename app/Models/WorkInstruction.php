<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\HasApprovals;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class WorkInstruction
 */
class WorkInstruction extends Model
{
    use HasFactory, SoftDeletes, Auditable, HasApprovals;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'part_id',
        'control_plan_id',
        'owner_id',
        'title',
        'revision',
        'content',
        'locked',
        'locked_reason',
        'status',
        'effective_date'
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'locked' => 'boolean',
            'status' => \App\Enums\DocumentStatus::class,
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
     * Get the controlPlan relation.
     */
    public function controlPlan(): BelongsTo
    {
        return $this->belongsTo(ControlPlan::class);
    }

    /**
     * Get the owner relation.
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}
