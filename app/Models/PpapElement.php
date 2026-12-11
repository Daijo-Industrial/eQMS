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
     * Explicit mapping from canonical PPAP element keys to implemented native eQMS modules.
     *
     * @var array<string, string>
     */
    public const NATIVE_SOURCES = [
        'element_1' => 'drawing',
        'element_2' => 'change_request',
        'element_4' => 'dfmea',
        'element_5' => 'process_flow',
        'element_6' => 'pfmea',
        'element_7' => 'control_plan',
    ];

    /**
     * Return the native source key for this element, or null if upload-only.
     */
    public function nativeSourceKey(): ?string
    {
        return self::NATIVE_SOURCES[$this->element_type] ?? null;
    }

    /**
     * Resolve the best matching native eQMS record for this PPAP element.
     * Prefers active/approved/released/resolved records over draft/pending ones.
     *
     * @return array{source: string, state: string, label: string, route: string, record: Model}|null
     */
    public function resolveNativeArtifact(?Part $part = null): ?array
    {
        $source = $this->nativeSourceKey();
        if (! $source) {
            return null;
        }

        $part = $part ?? $this->ppapPackage?->part;
        if (! $part) {
            return null;
        }

        $records = match ($source) {
            'drawing' => $part->relationLoaded('drawings') ? $part->drawings : $part->drawings()->get(),
            'change_request' => ChangeRequest::query()
                ->whereIn('affected_entity_type', ['Part', Part::class])
                ->where('affected_entity_id', $part->id)
                ->latest('id')
                ->get(),
            'dfmea' => $part->relationLoaded('dfmeas') ? $part->dfmeas : $part->dfmeas()->get(),
            'process_flow' => $part->relationLoaded('processFlows') ? $part->processFlows : $part->processFlows()->get(),
            'pfmea' => $part->relationLoaded('pfmeas') ? $part->pfmeas : $part->pfmeas()->get(),
            'control_plan' => $part->relationLoaded('controlPlans') ? $part->controlPlans : $part->controlPlans()->get(),
            default => collect(),
        };

        $readyStatuses = ['active', 'approved', 'released', 'resolved'];
        $excludedStatuses = ['rejected', 'archived', 'obsolete'];

        $pickStatus = function ($record): string {
            $raw = $record->status ?? null;

            return $raw instanceof \BackedEnum ? $raw->value : strtolower((string) $raw);
        };

        $chosen = $records->first(fn ($r) => in_array($pickStatus($r), $readyStatuses, true));
        $state = 'ready';

        if (! $chosen) {
            $chosen = $records->first(fn ($r) => ! in_array($pickStatus($r), $excludedStatuses, true));
            $state = 'draft';
        }

        if (! $chosen) {
            return null;
        }

        [$label, $route] = match ($source) {
            'drawing' => ['Drawing: '.($chosen->drawing_number ?? "#{$chosen->id}"), route('drawings.show', $chosen)],
            'change_request' => ['ECR: '.($chosen->cr_number ?? "#{$chosen->id}"), route('change-requests.show', $chosen)],
            'dfmea' => ['DFMEA: '.($chosen->title ?? "#{$chosen->id}"), route('dfmea.show', $chosen)],
            'process_flow' => ['Process Flow: '.($chosen->title ?? "#{$chosen->id}"), route('process-flows.show', $chosen)],
            'pfmea' => ['PFMEA: '.($chosen->title ?? "#{$chosen->id}"), route('pfmea.show', $chosen)],
            'control_plan' => ['Control Plan: '.($chosen->title ?? "#{$chosen->id}"), route('control-plans.show', $chosen)],
        };

        return [
            'source' => $source,
            'state' => $state,
            'label' => $label,
            'route' => $route,
            'record' => $chosen,
        ];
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
