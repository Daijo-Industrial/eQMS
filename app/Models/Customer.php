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
     * Standard AIAG PPAP 4th Edition default element requirement type for a submission level.
     */
    public static function defaultElementRequirementType(int $elementNumber, string $submissionLevel = 'level_3'): string
    {
        return match ($submissionLevel) {
            'level_1' => in_array($elementNumber, [18, 11], true) ? 'submit' : 'retain',
            'level_2' => in_array($elementNumber, [1, 2, 3, 5, 7, 18], true) ? 'submit' : 'retain',
            'level_3' => 'submit',
            'level_4' => in_array($elementNumber, [1, 2, 3, 5, 7, 18], true) ? 'submit' : 'retain',
            'level_5' => 'retain',
            default => 'submit',
        };
    }

    /**
     * Return this customer's default PPAP submission level (1-5).
     */
    public function getDefaultSubmissionLevel(): int
    {
        $raw = is_array($this->ppap_config) ? ($this->ppap_config['default_submission_level'] ?? 3) : 3;
        $level = (int) $raw;

        return ($level >= 1 && $level <= 5) ? $level : 3;
    }

    /**
     * Return normalized Customer-Specific Requirement (CSR) profile defaults.
     *
     * @return array{default_submission_level: int, ppk_threshold: float, cpk_threshold: float, psw_format: ?string, imds_required: bool, notes: ?string}
     */
    public function getCsrProfile(): array
    {
        $cfg = is_array($this->ppap_config) ? $this->ppap_config : [];

        return [
            'default_submission_level' => $this->getDefaultSubmissionLevel(),
            'ppk_threshold' => isset($cfg['ppk_threshold']) ? (float) $cfg['ppk_threshold'] : 1.67,
            'cpk_threshold' => isset($cfg['cpk_threshold']) ? (float) $cfg['cpk_threshold'] : 1.33,
            'psw_format' => $cfg['psw_format'] ?? null,
            'imds_required' => (bool) ($cfg['imds_required'] ?? false),
            'notes' => $cfg['csr_notes'] ?? null,
        ];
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

        return static::defaultElementRequirementType($elementNumber, $submissionLevel);
    }
}
