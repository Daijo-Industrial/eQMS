<?php

namespace App\Services;

use App\Models\ArtifactDependency;
use App\Models\Characteristic;
use App\Models\CharacteristicLink;
use App\Models\ControlPlan;
use App\Models\Part;
use App\Models\Pfmea;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class DependencyGraphService
{
    public function syncLink(Model $source, Model $target, string $type = 'traceability', bool $required = true): ArtifactDependency
    {
        return ArtifactDependency::updateOrCreate(
            [
                'source_entity_type' => class_basename($source),
                'source_entity_id' => $source->getKey(),
                'target_entity_type' => class_basename($target),
                'target_entity_id' => $target->getKey(),
                'dependency_type' => $type,
            ],
            ['required' => $required]
        );
    }

    /**
     * Traverse downstream dependencies breadth-first with cycle protection.
     *
     * @return Collection<int, array{entity_type: string, entity_id: int, dependency_type: string, required: bool}>
     */
    public function getDownstreamGraph(string $entityType, int $entityId): Collection
    {
        $rootType = class_basename($entityType);
        $queue = [['type' => $rootType, 'id' => $entityId]];
        $visited = ["{$rootType}:{$entityId}" => true];
        $results = collect();

        while (! empty($queue)) {
            $current = array_shift($queue);

            $edges = ArtifactDependency::query()
                ->where('source_entity_type', $current['type'])
                ->where('source_entity_id', $current['id'])
                ->get();

            foreach ($edges as $edge) {
                $key = "{$edge->target_entity_type}:{$edge->target_entity_id}";
                if (isset($visited[$key])) {
                    continue;
                }
                $visited[$key] = true;

                $results->push([
                    'entity_type' => $edge->target_entity_type,
                    'entity_id' => (int) $edge->target_entity_id,
                    'dependency_type' => $edge->dependency_type,
                    'required' => (bool) $edge->required,
                ]);

                $queue[] = [
                    'type' => $edge->target_entity_type,
                    'id' => (int) $edge->target_entity_id,
                ];
            }
        }

        return $results;
    }

    /**
     * Synchronize explicit graph edges for a Part's APQP chain.
     */
    public function syncPartChain(Part $part): void
    {
        $part->loadMissing([
            'drawings',
            'characteristics',
            'dfmeas',
            'processFlows',
            'pfmeas',
            'controlPlans',
            'workInstructions',
            'ppapPackages',
        ]);

        foreach ($part->drawings as $drawing) {
            $this->syncLink($part, $drawing);
        }

        foreach ($part->characteristics as $char) {
            $this->syncLink($part, $char);
        }

        foreach ($part->dfmeas as $dfmea) {
            if ($dfmea->drawing) {
                $this->syncLink($dfmea->drawing, $dfmea);
            } else {
                $this->syncLink($part, $dfmea);
            }
        }

        foreach ($part->processFlows as $flow) {
            $this->syncLink($part, $flow);
        }

        foreach ($part->pfmeas as $pfmea) {
            if ($pfmea->dfmea) {
                $this->syncLink($pfmea->dfmea, $pfmea);
            } else {
                $this->syncLink($part, $pfmea);
            }

            foreach ($part->processFlows as $flow) {
                $this->syncLink($flow, $pfmea, 'process_flow_to_pfmea');
            }
        }

        foreach ($part->characteristics as $char) {
            $char->loadMissing('links');
            foreach ($char->links as $link) {
                ArtifactDependency::updateOrCreate(
                    [
                        'source_entity_type' => 'Characteristic',
                        'source_entity_id' => $char->getKey(),
                        'target_entity_type' => class_basename($link->linkable_type),
                        'target_entity_id' => $link->linkable_id,
                        'dependency_type' => 'characteristic_'.$link->role,
                    ],
                    ['required' => true]
                );
            }
        }

        foreach ($part->controlPlans as $cp) {
            if ($cp->pfmea) {
                $this->syncLink($cp->pfmea, $cp);
            } else {
                $this->syncLink($part, $cp);
            }
        }

        foreach ($part->workInstructions as $wi) {
            if ($wi->controlPlan) {
                $this->syncLink($wi->controlPlan, $wi);
            } else {
                $this->syncLink($part, $wi);
            }
        }

        foreach ($part->ppapPackages as $ppap) {
            $this->syncLink($part, $ppap);
        }
    }

    /**
     * Flag linked PFMEA, Control Plan, and active PPAP packages for review
     * when a special characteristic or risk rating changes.
     */
    public function flagDownstreamForReview(Characteristic $characteristic, string $reason): void
    {
        $characteristic->loadMissing(['links', 'part.ppapPackages']);

        $pfmeaIds = [];
        $controlPlanIds = [];

        foreach ($characteristic->links as $link) {
            $type = class_basename($link->linkable_type);
            if ($type === 'Pfmea') {
                $pfmeaIds[] = (int) $link->linkable_id;
            } elseif ($type === 'ControlPlan') {
                $controlPlanIds[] = (int) $link->linkable_id;
            }
        }

        if (! empty($pfmeaIds)) {
            Pfmea::whereIn('id', $pfmeaIds)->update([
                'needs_review' => true,
                'review_reason' => $reason,
            ]);
        }

        // Also flag Control Plans linked directly OR referencing any flagged PFMEA
        $cpQuery = ControlPlan::query();
        $hasCpCondition = false;
        if (! empty($controlPlanIds)) {
            $cpQuery->orWhereIn('id', $controlPlanIds);
            $hasCpCondition = true;
        }
        if (! empty($pfmeaIds)) {
            $cpQuery->orWhereIn('pfmea_id', $pfmeaIds);
            $hasCpCondition = true;
        }
        if ($hasCpCondition) {
            $cpQuery->update([
                'needs_review' => true,
                'review_reason' => $reason,
            ]);
        }

        if ($characteristic->part) {
            $characteristic->part->ppapPackages()->update([
                'needs_review' => true,
                'review_reason' => $reason,
            ]);
        }

        app(AuditService::class)->log(
            'review_flagged',
            'Characteristic',
            $characteristic->id,
            null,
            "Downstream Core Tools & PPAP flagged for review: {$reason}"
        );
    }
}
