<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use HasFactory, SoftDeletes, Auditable;

    protected $fillable = [
        'name',
        'code',
        'contact_name',
        'contact_email',
        'contact_phone',
        'address',
        'status',
        'notes',
        'ppap_config',
    ];

    protected $casts = [
        'ppap_config' => 'array',
    ];

    public function parts(): HasMany
    {
        return $this->hasMany(Part::class);
    }

    public function ppapPackages(): HasManyThrough
    {
        return $this->hasManyThrough(PpapPackage::class, Part::class);
    }

    /**
     * Get default AIAG PPAP Element requirement type for a given submission level.
     * Requirement types: 'submit' (S), 'retain' (R), 'waived' (N/A)
     */
    public function getElementRequirementType(int $elementNumber, string $submissionLevel = 'level_3'): string
    {
        // Check if custom matrix is defined for this customer
        if (is_array($this->ppap_config) && isset($this->ppap_config[$submissionLevel][$elementNumber])) {
            return $this->ppap_config[$submissionLevel][$elementNumber];
        }

        // Standard AIAG PPAP 4th Edition Default Level Matrices
        return match ($submissionLevel) {
            'level_1' => in_array($elementNumber, [18, 11]) ? 'submit' : 'retain', // Warrant + Appearance
            'level_2' => in_array($elementNumber, [1, 2, 3, 5, 7, 18]) ? 'submit' : 'retain',
            'level_3' => 'submit', // All 18 elements submitted to customer
            'level_4' => in_array($elementNumber, [1, 2, 3, 5, 7, 18]) ? 'submit' : 'retain',
            'level_5' => 'retain', // Reviewed at supplier location
            default => 'submit',
        };
    }
}
