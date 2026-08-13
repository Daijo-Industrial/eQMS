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
 * Class PpapPackage
 */
class PpapPackage extends Model
{
    use HasFactory, SoftDeletes, Auditable, HasApprovals;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'part_id',
        'owner_id',
        'level',
        'status',
        'submission_date',
        'due_date',
        'effective_date'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'status' => \App\Enums\PpapStatus::class,
        'submission_date' => 'datetime',
        'due_date' => 'datetime',
        'effective_date' => 'datetime',
    ];

    /**
     * Get the part relation.
     */
    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    /**
     * Delegate supplier to Part master as Single Source of Truth.
     */
    public function getSupplierAttribute(): ?Supplier
    {
        return $this->part?->supplier;
    }

    /**
     * Get the owner relation.
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * Get the elements relation.
     */
    public function elements(): HasMany
    {
        return $this->hasMany(PpapElement::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(SupplierSubmission::class, 'ppap_package_id');
    }
}
