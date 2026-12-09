<?php

namespace App\Services;

use App\Models\ChangeRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ChangeRequestService
{
    protected AuditService $auditService;
    protected WorkflowEngine $workflowEngine;
    protected ApprovalService $approvalService;

    public function __construct(AuditService $auditService, WorkflowEngine $workflowEngine, ApprovalService $approvalService)
    {
        $this->auditService = $auditService;
        $this->workflowEngine = $workflowEngine;
        $this->approvalService = $approvalService;
    }

    public function create(array $data): ChangeRequest
    {
        return DB::transaction(function () use ($data) {
            $data['initiator_id'] = auth()->id() ?? $data['initiator_id'] ?? null;
            $data['status'] = 'pending';

            if (isset($data['entity_type']) && ! isset($data['affected_entity_type'])) {
                $data['affected_entity_type'] = $data['entity_type'];
            }
            if (isset($data['entity_id']) && ! isset($data['affected_entity_id'])) {
                $data['affected_entity_id'] = $data['entity_id'];
            }

            // Auto-assign cr_number if omitted
            $data['cr_number'] = ! empty($data['cr_number']) ? $data['cr_number'] : ChangeRequest::generateNextCrNumber();

            // Auto-inherit customer_id from selected Part or Drawing
            if (empty($data['customer_id']) && ! empty($data['affected_entity_id'])) {
                $entityType = $data['affected_entity_type'] ?? '';
                if (str_contains($entityType, 'Part')) {
                    $part = \App\Models\Part::find($data['affected_entity_id']);
                    if ($part?->customer_id) {
                        $data['customer_id'] = $part->customer_id;
                    }
                } elseif (str_contains($entityType, 'Drawing')) {
                    $drawing = \App\Models\Drawing::with('part')->find($data['affected_entity_id']);
                    if ($drawing?->part?->customer_id) {
                        $data['customer_id'] = $drawing->part->customer_id;
                    }
                }
            }

            $changeRequest = ChangeRequest::create($data);

            // Auto-populate change_request_impacts table
            $impacts = $this->workflowEngine->propagateImpact($changeRequest->affected_entity_type, (int) $changeRequest->affected_entity_id);
            foreach ($impacts as $impact) {
                $changeRequest->impacts()->create([
                    'entity_type' => $impact['entity_type'],
                    'entity_id' => $impact['entity_id'],
                    'impact_description' => "Impacted downstream {$impact['entity_type']}: {$impact['name']} ({$impact['details']})",
                    'status' => 'pending',
                ]);
            }

            $this->auditService->log('created', 'ChangeRequest', $changeRequest->id, null, 'Change request initiated', null, null, null, 'pending');
            $this->workflowEngine->trigger('ChangeRequest', 'created', $changeRequest);

            // Find approver (admin or quality engineer or system fallback)
            $approver = User::whereHas('roles', function ($q) {
                $q->whereIn('name', ['admin', 'quality_engineer', 'engineering']);
            })->where('id', '!=', auth()->id())->first() ?? User::first();

            if ($approver) {
                $this->approvalService->requestApproval($changeRequest, $approver, "ECR Approval: {$changeRequest->title}");
            }

            return $changeRequest;
        });
    }

    public function analyzeImpact(ChangeRequest $changeRequest): Collection
    {
        $impacts = $this->workflowEngine->propagateImpact('ChangeRequest', $changeRequest->id);
        return new Collection($impacts);
    }

    public function resolve(ChangeRequest $changeRequest, string $resolution): ChangeRequest
    {
        return DB::transaction(function () use ($changeRequest, $resolution) {
            $oldStatus = is_object($changeRequest->status) && isset($changeRequest->status->value)
                ? $changeRequest->status->value
                : (string) $changeRequest->status;

            $changeRequest->update([
                'status' => 'resolved',
                'resolution' => $resolution,
                'resolved_at' => now(),
            ]);

            $changeRequest->impacts()->update([
                'status' => 'resolved',
                'resolved_at' => now(),
            ]);

            $this->auditService->log('resolved', 'ChangeRequest', $changeRequest->id, null, 'Change request resolved: '.$resolution, null, null, $oldStatus, 'resolved');
            $this->workflowEngine->trigger('ChangeRequest', 'resolved', $changeRequest);

            return $changeRequest;
        });
    }
}
