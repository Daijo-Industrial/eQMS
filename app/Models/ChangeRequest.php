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
        'cr_number',
        'initiator_id',
        'affected_entity_type',
        'affected_entity_id',
        'customer_id',
        'customer_eo_number',
        'title',
        'description',
        'before_condition',
        'after_condition',
        'priority',
        'change_type',
        'category_4m',
        'change_nature',
        'temp_start_date',
        'temp_end_date',
        'temp_lot_quantity',
        'information_date',
        'training_date',
        'customer_notified',
        'customer_approval_required',
        'customer_approved',
        'document_revision',
        'status',
        'resolution',
        'resolved_at',
        'effective_date',
        'remarks',
    ];

    /**
     * Generate next sequential CR Number in ECR-YYYY-XXXX format.
     */
    public static function generateNextCrNumber(?int $year = null): string
    {
        $year = $year ?? (int) date('Y');
        $prefix = "ECR-{$year}-";
        $latest = static::withTrashed()
            ->where('cr_number', 'like', "{$prefix}%")
            ->orderByRaw('LENGTH(cr_number) DESC, cr_number DESC')
            ->first();

        if ($latest && preg_match('/' . preg_quote($prefix, '/') . '(\d+)/', $latest->cr_number, $matches)) {
            $seq = (int) $matches[1] + 1;
        } else {
            $seq = static::withTrashed()->count() + 1;
        }

        return sprintf('%s%04d', $prefix, $seq);
    }

    /**
     * Get human-friendly 4M category label.
     */
    public function getCategory4mLabelAttribute(): string
    {
        return match ($this->category_4m) {
            'material' => 'Material',
            'machine' => 'Machine / Tooling',
            'method' => 'Method / Process',
            'man' => 'Man / Operator',
            default => $this->category_4m ? ucfirst($this->category_4m) : 'General',
        };
    }

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'status' => \App\Enums\ChangeRequestStatus::class,
        'resolved_at' => 'datetime',
        'effective_date' => 'date',
        'temp_start_date' => 'date',
        'temp_end_date' => 'date',
        'information_date' => 'date',
        'training_date' => 'date',
        'customer_notified' => 'boolean',
        'customer_approval_required' => 'boolean',
        'customer_approved' => 'boolean',
    ];

    /**
     * Get the customer relation.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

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
