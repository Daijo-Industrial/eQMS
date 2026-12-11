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
 * Class Part
 */
class Part extends Model
{
    use HasFactory, SoftDeletes, Auditable, HasApprovals;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'part_number',
        'name',
        'model',
        'revision',
        'owner_id',
        'supplier_id',
        'customer_id',
        'customer_part_number',
        'status',
        'effective_date'
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'status' => \App\Enums\PartStatus::class,
        'effective_date' => 'date',
    ];

    /**
     * Get the owner relation.
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * Get the supplier relation.
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * Get the customer relation.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Get the drawings relation.
     */
    public function drawings(): HasMany
    {
        return $this->hasMany(Drawing::class);
    }

    /**
     * Get the dfmeas relation.
     */
    public function dfmeas(): HasMany
    {
        return $this->hasMany(Dfmea::class);
    }

    /**
     * Get the pfmeas relation.
     */
    public function pfmeas(): HasMany
    {
        return $this->hasMany(Pfmea::class);
    }

    /**
     * Get the processFlows relation.
     */
    public function processFlows(): HasMany
    {
        return $this->hasMany(ProcessFlow::class);
    }

    /**
     * Get the controlPlans relation.
     */
    public function controlPlans(): HasMany
    {
        return $this->hasMany(ControlPlan::class);
    }

    /**
     * Get the workInstructions relation.
     */
    public function workInstructions(): HasMany
    {
        return $this->hasMany(WorkInstruction::class);
    }

    /**
     * Get the ppapPackages relation.
     */
    public function ppapPackages(): HasMany
    {
        return $this->hasMany(PpapPackage::class);
    }

    /**
     * Get the part revisions relation.
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(PartRevision::class)->orderByDesc('id');
    }

    /**
     * Get the single currently effective released revision.
     */
    public function effectiveRevision(): ?PartRevision
    {
        return $this->revisions()->where('state', \App\Enums\RevisionState::RELEASED->value)->first();
    }

    /**
     * Get the latest revision regardless of state.
     */
    public function latestRevision(): ?PartRevision
    {
        return $this->revisions()->first();
    }

    /**
     * Get the characteristics relation.
     */
    public function characteristics(): HasMany
    {
        return $this->hasMany(Characteristic::class);
    }

    /**
     * Get BOM rows where this part is used as a child component.
     */
    public function usedInBomItems(): HasMany
    {
        return $this->hasMany(PartBomItem::class, 'child_part_id');
    }

    /**
     * Get Change Requests targeting this part.
     */
    public function changeRequests(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(ChangeRequest::class, 'affected', 'affected_entity_type', 'affected_entity_id');
    }

    /**
     * Get or auto-initialize the primary PPAP Quality Vault for this Part.
     */
    public function getPrimaryPpapPackageAttribute(): PpapPackage
    {
        $package = $this->ppapPackages()->first();
        if (!$package) {
            $customer = $this->customer;
            $level = $customer?->getDefaultSubmissionLevel() ?? 3;

            $package = $this->ppapPackages()->create([
                'part_revision_id' => $this->latestRevision()?->id,
                'supplier_id' => $this->supplier_id,
                'owner_id' => $this->owner_id ?? auth()->id(),
                'level' => $level,
                'submission_level' => 'level_'.$level,
                'status' => 'draft',
            ]);

            $package->initializeOrSyncElements($customer);
        }

        return $package;
    }

    /**
     * Get audit readiness metrics array for this Part.
     */
    public function getAuditReadinessAttribute(): array
    {
        $package = $this->ppap_packages_count ?? $this->ppapPackages()->count() > 0 
            ? $this->ppapPackages->first() 
            : $this->primary_ppap_package;

        $elements = $package?->elements ?? collect();
        $total = $elements->count() > 0 ? $elements->count() : 18;

        $fulfilled = 0;
        foreach ($elements as $el) {
            $name = strtolower($el->element_name);
            $hasFile = !empty($el->file_path) || ($el->relationLoaded('files') ? $el->files->count() > 0 : $el->files()->count() > 0);
            $isApproved = ($el->approval_status instanceof \App\Enums\PpapElementStatus ? $el->approval_status->value : (string)$el->approval_status) === 'approved';
            $isWaived = $el->isWaived();
            
            // Check native eQMS modules
            $hasNative = false;
            if (str_contains($name, 'design record') && $this->drawings?->count() > 0) $hasNative = true;
            elseif (str_contains($name, 'dfmea') && $this->dfmeas?->count() > 0) $hasNative = true;
            elseif (str_contains($name, 'process flow') && $this->processFlows?->count() > 0) $hasNative = true;
            elseif (str_contains($name, 'pfmea') && $this->pfmeas?->count() > 0) $hasNative = true;
            elseif (str_contains($name, 'control plan') && $this->controlPlans?->count() > 0) $hasNative = true;

            if ($hasFile || $isApproved || $isWaived || $hasNative) {
                $fulfilled++;
            }
        }

        $missingGaps = max(0, $total - $fulfilled);
        $percent = $total > 0 ? round(($fulfilled / $total) * 100) : 0;

        return [
            'total' => $total,
            'fulfilled' => $fulfilled,
            'missing_gaps' => $missingGaps,
            'percent' => $percent,
            'package_id' => $package?->id,
        ];
    }
}
