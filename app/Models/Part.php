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
     * Get the characteristics relation.
     */
    public function characteristics(): HasMany
    {
        return $this->hasMany(Characteristic::class);
    }

    /**
     * Get or auto-initialize the primary PPAP Quality Vault for this Part.
     */
    public function getPrimaryPpapPackageAttribute(): PpapPackage
    {
        $package = $this->ppapPackages()->first();
        if (!$package) {
            $package = $this->ppapPackages()->create([
                'owner_id' => $this->owner_id ?? auth()->id(),
                'level' => 3,
                'status' => 'draft',
            ]);

            $standardElements = [
                'Design Records',
                'Engineering Change Documents',
                'Customer Engineering Approval',
                'Design Failure Mode and Effects Analysis (DFMEA)',
                'Process Flow Diagram',
                'Process Failure Mode and Effects Analysis (PFMEA)',
                'Control Plan',
                'Measurement System Analysis (MSA) Studies',
                'Dimensional Results',
                'Records of Material / Performance Test Results',
                'Initial Process Studies (Capability Studies)',
                'Qualified Laboratory Documentation',
                'Appearance Approval Report (AAR)',
                'Sample Production Parts',
                'Master Sample',
                'Checking Aids',
                'Customer Specific Requirements',
                'Part Submission Warrant (PSW)'
            ];

            foreach ($standardElements as $index => $elementName) {
                $package->elements()->create([
                    'element_type' => 'element_' . ($index + 1),
                    'element_name' => $elementName,
                    'approval_status' => 'pending'
                ]);
            }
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
            $isWaived = in_array(($el->approval_status instanceof \App\Enums\PpapElementStatus ? $el->approval_status->value : (string)$el->approval_status), ['waived', 'not_applicable']);
            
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
