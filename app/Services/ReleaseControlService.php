<?php

namespace App\Services;

use App\Enums\RevisionState;
use App\Models\ChangeRequest;
use App\Models\PartRevision;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ReleaseControlService
{
    public function __construct(
        protected WorkflowEngine $workflowEngine,
        protected AuditService $auditService,
        protected BomHierarchyService $bomHierarchy
    ) {}

    /**
     * Evaluate whether a PartRevision is eligible for production release.
     *
     * @return array{can_release: bool, blockers: array<int, string>}
     */
    public function canReleaseRevision(PartRevision $revision): array
    {
        $blockers = [];
        $state = $revision->state instanceof RevisionState
            ? $revision->state->value
            : (string) $revision->state;

        if ($state !== RevisionState::APPROVED->value) {
            $blockers[] = "Part revision {$revision->revision} must be in APPROVED state before release (current: {$state}).";
        }

        $part = $revision->part()->with([
            'drawings',
            'dfmeas',
            'pfmeas',
            'controlPlans',
            'workInstructions',
            'ppapPackages.elements',
            'customer',
        ])->first();

        if (! $part) {
            $blockers[] = 'Parent part not found.';

            return ['can_release' => false, 'blockers' => $blockers];
        }

        // 1. Check APQP pillar readiness via WorkflowEngine
        $engineCheck = $this->workflowEngine->canReleaseProduction($part);
        foreach ($engineCheck['blockers'] as $b) {
            $blockers[] = $b;
        }

        // 2. Check mandatory PPAP elements (per Customer / Level matrix)
        $ppap = $revision->ppapPackages()->with('elements')->first()
            ?? $part->ppapPackages()->with('elements')->first();

        if ($ppap) {
            $submissionLevel = 'level_'.($ppap->level ?? 3);
            foreach ($ppap->elements as $index => $element) {
                $elNum = $index + 1;
                if (preg_match('/element_(\d+)/', (string) $element->element_type, $m)) {
                    $elNum = (int) $m[1];
                }
                $requirement = $part->customer
                    ? $part->customer->getElementRequirementType($elNum, $submissionLevel)
                    : 'submit';

                if ($requirement === 'submit') {
                    $elStatus = is_object($element->approval_status) && isset($element->approval_status->value)
                        ? $element->approval_status->value
                        : (string) $element->approval_status;
                    if (! in_array($elStatus, ['approved', 'waived'], true)) {
                        $blockers[] = "Mandatory PPAP element '{$element->element_name}' is not approved ({$elStatus}).";
                    }
                }
            }
        }

        // 3. Check active/unresolved Change Requests affecting this Part or PartRevision
        $activeChangeRequests = ChangeRequest::query()
            ->where(function ($q) use ($part, $revision) {
                $q->where(function ($sub) use ($part) {
                    $sub->whereIn('affected_entity_type', ['Part', Part::class])
                        ->where('affected_entity_id', $part->id);
                })->orWhere(function ($sub) use ($revision) {
                    $sub->whereIn('affected_entity_type', ['PartRevision', PartRevision::class])
                        ->where('affected_entity_id', $revision->id);
                });
            })
            ->whereNotIn('status', ['resolved', 'rejected'])
            ->count();

        if ($activeChangeRequests > 0) {
            $blockers[] = "{$activeChangeRequests} active Engineering Change Request(s) must be resolved before release.";
        }

        // 4. Check required BOM child PPAP readiness
        foreach ($this->bomHierarchy->getBomBlockers($revision) as $bomBlocker) {
            $blockers[] = $bomBlocker;
        }

        // 5. Check active/unresolved Change Requests affecting descendant BOM child parts/revisions
        $descendants = $this->bomHierarchy->getDescendantBomItems($revision);
        $childPartIds = $descendants->pluck('child_part_id')->unique()->values()->all();
        $childRevisionIds = $descendants
            ->map(fn ($item) => $item->resolvedChildRevision()?->id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (! empty($childPartIds) || ! empty($childRevisionIds)) {
            $childActiveEcrs = ChangeRequest::query()
                ->where(function ($q) use ($childPartIds, $childRevisionIds) {
                    if (! empty($childPartIds)) {
                        $q->orWhere(function ($sub) use ($childPartIds) {
                            $sub->whereIn('affected_entity_type', ['Part', Part::class])
                                ->whereIn('affected_entity_id', $childPartIds);
                        });
                    }
                    if (! empty($childRevisionIds)) {
                        $q->orWhere(function ($sub) use ($childRevisionIds) {
                            $sub->whereIn('affected_entity_type', ['PartRevision', PartRevision::class])
                                ->whereIn('affected_entity_id', $childRevisionIds);
                        });
                    }
                })
                ->whereNotIn('status', ['resolved', 'rejected'])
                ->count();

            if ($childActiveEcrs > 0) {
                $blockers[] = "{$childActiveEcrs} active BOM child Engineering Change Request(s) must be resolved before release.";
            }
        }

        return [
            'can_release' => empty($blockers),
            'blockers' => array_values(array_unique($blockers)),
        ];
    }

    /**
     * Return release blockers enriched with category and direct action links for the UI.
     *
     * @return array<int, array{message: string, category: string, action_url: string, action_label: string}>
     */
    public function getStructuredBlockers(PartRevision $revision): array
    {
        $result = $this->canReleaseRevision($revision);
        $part = $revision->part;
        $ppap = $part ? ($revision->ppapPackages()->first() ?? $part->ppapPackages()->first()) : null;

        return array_map(function (string $message) use ($part, $ppap): array {
            $lower = strtolower($message);

            if (str_contains($lower, 'engineering change request') || str_contains($lower, 'ecr')) {
                return [
                    'message' => $message,
                    'category' => 'ecr',
                    'action_url' => route('change-requests.index'),
                    'action_label' => 'View ECRs',
                ];
            }

            if (str_contains($lower, 'bom child part')) {
                return [
                    'message' => $message,
                    'category' => 'bom',
                    'action_url' => $part ? route('parts.show', [$part, 'tab' => 'bom']) : '#',
                    'action_label' => 'View BOM',
                ];
            }

            if (str_contains($lower, 'ppap')) {
                return [
                    'message' => $message,
                    'category' => 'ppap',
                    'action_url' => $ppap ? route('ppap.show', $ppap) : ($part ? route('ppap.create', ['part_id' => $part->id]) : '#'),
                    'action_label' => $ppap ? 'Open PPAP' : 'Create PPAP',
                ];
            }

            if (str_contains($lower, 'part revision') && str_contains($lower, 'approved')) {
                return [
                    'message' => $message,
                    'category' => 'revision',
                    'action_url' => $part ? route('parts.show', [$part, 'tab' => 'revisions']) : '#',
                    'action_label' => 'View Revisions',
                ];
            }

            return [
                'message' => $message,
                'category' => 'apqp',
                'action_url' => $part ? route('parts.show', [$part, 'tab' => 'documents']) : '#',
                'action_label' => 'View Artifacts',
            ];
        }, $result['blockers']);
    }

    /**
     * Atomically release a PartRevision to production using row-level locking.
     */
    public function releaseRevision(PartRevision $revision, User $actor): PartRevision
    {
        return DB::transaction(function () use ($revision, $actor) {
            /** @var PartRevision $locked */
            $locked = PartRevision::where('id', $revision->id)
                ->lockForUpdate()
                ->firstOrFail();

            $eligibility = $this->canReleaseRevision($locked);
            if (! $eligibility['can_release']) {
                throw new RuntimeException('Production release blocked: '.implode(' ', $eligibility['blockers']));
            }

            $previousState = $locked->state instanceof RevisionState
                ? $locked->state->value
                : (string) $locked->state;

            // Supersede any currently released (or review_required previously released) revisions for the same Part
            $priorReleased = PartRevision::where('part_id', $locked->part_id)
                ->where('id', '!=', $locked->id)
                ->whereIn('state', [RevisionState::RELEASED->value, RevisionState::REVIEW_REQUIRED->value])
                ->lockForUpdate()
                ->get();

            foreach ($priorReleased as $oldRev) {
                $oldState = $oldRev->state instanceof RevisionState ? $oldRev->state->value : (string) $oldRev->state;
                $oldRev->update([
                    'state' => RevisionState::SUPERSEDED->value,
                    'superseded_by_id' => $locked->id,
                ]);

                $this->auditService->log(
                    'superseded',
                    'PartRevision',
                    $oldRev->id,
                    $oldRev->revision,
                    "Superseded by revision {$locked->revision}",
                    null,
                    ['superseded_by_id' => $locked->id],
                    $oldState,
                    RevisionState::SUPERSEDED->value
                );
            }

            $locked->update([
                'state' => RevisionState::RELEASED->value,
                'effective_at' => now(),
                'released_by' => $actor->id,
            ]);

            // Keep parent Part synced for backward compatibility
            $locked->part()->update([
                'revision' => $locked->revision,
                'status' => 'active',
                'effective_date' => now()->toDateString(),
            ]);

            $this->auditService->log(
                'released',
                'PartRevision',
                $locked->id,
                $locked->revision,
                "Part revision {$locked->revision} released to production",
                null,
                ['part_id' => $locked->part_id],
                $previousState,
                RevisionState::RELEASED->value
            );

            return $locked->fresh();
        });
    }
}
