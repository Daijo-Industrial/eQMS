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
        'revision',
        'owner_id',
        'supplier_id',
        'status',
        'effective_date'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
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
     * Get the changeRequests relation.
     */
    public function changeRequests(): HasMany
    {
        return $this->hasMany(ChangeRequest::class, 'affected_entity_id')
            ->where('affected_entity_type', self::class);
    }
}
