<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\HasApprovals;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class PfmeaRevision
 */
class PfmeaRevision extends Model
{
    use HasFactory, SoftDeletes, Auditable, HasApprovals;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'pfmea_id',
        'revision',
        'revision_number',
        'content',
        'process_step',
        'severity',
        'occurrence',
        'detection',
        'rpn',
        'recommended_actions',
        'reviewed_by',
        'status',
        'approval_state',
        'effective_date',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'content' => 'array',
        ];
    }

    /**
     * Get the pfmea relation.
     */
    public function pfmea(): BelongsTo
    {
        return $this->belongsTo(Pfmea::class);
    }

    /**
     * Get the reviewedBy relation.
     */
    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
