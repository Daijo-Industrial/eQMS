<?php

namespace App\Services;

use App\Models\ArtifactDependency;
use App\Models\Part;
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
}
