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
        'part_revision_id',
        'supplier_id',
        'owner_id',
        'level',
        'submission_level',
        'submission_reason',
        'status',
        'submission_date',
        'due_date',
        'effective_date',
        'needs_review',
        'review_reason',
    ];

    /**
     * Initialize or resync standard PPAP elements using the customer's CSR matrix.
     */
    public function initializeOrSyncElements(?Customer $customer = null): void
    {
        $customer = $customer ?? $this->part?->customer;
        $level = (int) ($this->level ?: ($customer?->getDefaultSubmissionLevel() ?? 3));
        $submissionLevel = 'level_'.$level;

        if ($this->submission_level !== $submissionLevel || (int) $this->level !== $level) {
            $this->update([
                'level' => $level,
                'submission_level' => $submissionLevel,
            ]);
        }

        $index = 0;
        foreach (PpapElementDefinition::activeElementsMap() as $elementKey => $elementName) {
            $index++;
            $elNum = $index;
            if (preg_match('/element_(\d+)/', (string) $elementKey, $m)) {
                $elNum = (int) $m[1];
            }

            $requirementType = $customer
                ? $customer->getElementRequirementType($elNum, $submissionLevel)
                : Customer::defaultElementRequirementType($elNum, $submissionLevel);

            $existing = $this->elements()->where('element_type', $elementKey)->first();
            if ($existing) {
                $existing->update(['requirement_type' => $requirementType]);
            } else {
                $this->elements()->create([
                    'element_type' => $elementKey,
                    'element_name' => $elementName,
                    'approval_status' => 'pending',
                    'requirement_type' => $requirementType,
                ]);
            }
        }
    }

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
        'needs_review' => 'boolean',
    ];

    /**
     * Get the part relation.
     */
    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    public function partRevision(): BelongsTo
    {
        return $this->belongsTo(PartRevision::class);
    }

    public function supplierRelation(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    /**
     * Resolve supplier from package or parent Part master.
     */
    public function getSupplierAttribute(): ?Supplier
    {
        if ($this->supplier_id) {
            return $this->supplierRelation;
        }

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
