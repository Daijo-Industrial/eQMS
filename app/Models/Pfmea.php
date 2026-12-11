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
 * Class Pfmea
 */
class Pfmea extends Model
{
    use HasFactory, SoftDeletes, Auditable, HasApprovals;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'number',
        'title',
        'description',
        'part_id',
        'dfmea_id',
        'owner_id',
        'status',
        'needs_review',
        'review_reason',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'status' => \App\Enums\DocumentStatus::class,
        'needs_review' => 'boolean',
    ];

    public function getDocumentNumberAttribute(): string
    {
        return $this->number ?? ('PFMEA-' . str_pad($this->id, 4, '0', STR_PAD_LEFT));
    }

    public function dfmea(): BelongsTo
    {
        return $this->belongsTo(Dfmea::class);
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
     * Get the revisions relation.
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(PfmeaRevision::class);
    }
}
