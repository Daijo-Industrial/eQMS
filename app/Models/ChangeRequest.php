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
        'affected_type',
        'affected_id',
        'title',
        'description',
        'status'
    ];

    /**
     * Get the affected relation.
     */
    public function affected(): MorphTo
    {
        return $this->morphTo();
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
}
