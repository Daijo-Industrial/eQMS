<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class ChangeRequest
 */
class ChangeRequest extends Model
{
    use HasFactory, SoftDeletes, Auditable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'initiator_id',
        'affected_entity_type',
        'affected_entity_id',
        'title',
        'description',
        'priority',
        'change_type',
        'status',
        'resolution',
        'resolved_at',
        'effective_date'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'status' => \App\Enums\ChangeRequestStatus::class,
        'resolved_at' => 'datetime',
        'effective_date' => 'date',
    ];

    /**
     * Get the affected relation.
     */
    public function affected(): MorphTo
    {
        return $this->morphTo(null, 'affected_entity_type', 'affected_entity_id');
    }

    /**
     * Get the initiator relation.
     */
    public function initiator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiator_id');
    }

    /**
     * Get the impacts relation.
     */
    public function impacts(): HasMany
    {
        return $this->hasMany(ChangeRequestImpact::class);
    }

    /**
     * Get the approvals relation.
     */
    public function approvals(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(Approval::class, 'approvable');
    }
}
