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
        'element_type',
        'element_name',
        'file_path',
        'file_name',
        'revision',
        'type',
        'reviewer_id',
        'approval_status',
        'status',
        'requirement_type',
        'comments'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'approval_status' => \App\Enums\PpapElementStatus::class,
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

    /**
     * Get multi-file vault attachments relation.
     */
    public function files(): HasMany
    {
        return $this->hasMany(PpapElementFile::class);
    }

    /**
     * Whether this element is waived by reviewer status or Customer CSR matrix.
     */
    public function isWaived(): bool
    {
        $status = $this->approval_status instanceof \BackedEnum
            ? $this->approval_status->value
            : (string) $this->approval_status;

        return in_array($status, ['waived', 'not_applicable'], true)
            || ($this->requirement_type ?? null) === 'waived';
    }
}
