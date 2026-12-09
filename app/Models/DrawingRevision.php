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
 * Class DrawingRevision
 */
class DrawingRevision extends Model
{
    use HasFactory, SoftDeletes, Auditable, HasApprovals;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'drawing_id',
        'revision',
        'file_path',
        'file_name',
        'file_size',
        'sha256',
        'mime_type',
        'notes',
        'effective_date',
        'uploaded_by',
        'status',
        'approval_state'
    ];

    /**
     * Get the drawing relation.
     */
    public function drawing(): BelongsTo
    {
        return $this->belongsTo(Drawing::class);
    }

    /**
     * Get the uploadedBy relation.
     */
    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Get the characteristics relation.
     */
    public function characteristics(): HasMany
    {
        return $this->hasMany(Characteristic::class);
    }
}
