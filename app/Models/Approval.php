<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Class Approval
 */
class Approval extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'workflow_instance_id',
        'step_key',
        'approval_mode',
        'approvable_type',
        'approvable_id',
        'title',
        'requested_by',
        'assigned_to',
        'status',
        'decided_at',
        'comments'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'status' => \App\Enums\ApprovalStatus::class,
    ];

    /**
     * Get the approvable relation.
     */
    public function approvable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Get the requestedBy relation.
     */
    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * Get the assignedTo relation.
     */
    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Get the histories relation.
     */
    public function histories(): HasMany
    {
        return $this->hasMany(ApprovalHistory::class);
    }

    /**
     * Alias for histories relation.
     */
    public function history(): HasMany
    {
        return $this->histories();
    }
}
