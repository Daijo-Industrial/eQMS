<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class PpapElement
 */
class PpapElement extends Model
{
    use HasFactory, SoftDeletes, Auditable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'ppap_package_id',
        'type',
        'reviewer_id',
        'status',
        'comments'
    ];

    /**
     * Get the ppapPackage relation.
     */
    public function ppapPackage(): BelongsTo
    {
        return $this->belongsTo(PpapPackage::class);
    }

    /**
     * Get the reviewer relation.
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    /**
     * Get the histories relation.
     */
    public function histories(): HasMany
    {
        return $this->hasMany(PpapElementHistory::class);
    }
}
