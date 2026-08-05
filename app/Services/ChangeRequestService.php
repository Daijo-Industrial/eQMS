<?php

namespace App\Services;

use App\Models\ChangeRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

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
        $data['initiator_id'] = auth()->id() ?? $data['initiator_id'] ?? null;
        $data['status'] = 'pending_approval';

        if (isset($data['entity_type']) && !isset($data['affected_entity_type'])) {
            $data['affected_entity_type'] = $data['entity_type'];
        }
        if (isset($data['entity_id']) && !isset($data['affected_entity_id'])) {
            $data['affected_entity_id'] = $data['entity_id'];
        }

        $changeRequest = ChangeRequest::create($data);

        // Auto-populate change_request_impacts table
        $impacts = $this->workflowEngine->propagateImpact($changeRequest->affected_entity_type, $changeRequest->affected_entity_id);
        foreach ($impacts as $impact) {
            $changeRequest->impacts()->create([
                'entity_type' => $impact['entity_type'],
                'entity_id' => $impact['entity_id'],
                'impact_description' => "Impacted downstream {$impact['entity_type']}: {$impact['name']} ({$impact['details']})",
                'status' => 'pending',
            ]);
        }

        $this->auditService->log('created', 'ChangeRequest', $changeRequest->id, null, 'Change request initiated');
        $this->workflowEngine->trigger('ChangeRequest', 'created', $changeRequest);

        // Find approver (admin or quality engineer or system fallback)
        $approver = User::whereHas('roles', function ($q) {
            $q->whereIn('name', ['admin', 'quality_engineer', 'engineering']);
        })->where('id', '!=', auth()->id())->first() ?? User::first();

        if ($approver) {
            $this->approvalService->requestApproval($changeRequest, $approver, "ECR Approval: {$changeRequest->title}");
        }

        return $changeRequest;
    }

    public function analyzeImpact(ChangeRequest $changeRequest): Collection
    {
        $impacts = $this->workflowEngine->propagateImpact('ChangeRequest', $changeRequest->id);
        return new Collection($impacts);
    }

    public function resolve(ChangeRequest $changeRequest, string $resolution): ChangeRequest
    {
        $changeRequest->update([
            'status' => 'resolved',
            'resolution' => $resolution,
            'resolved_at' => now()
        ]);

        $changeRequest->impacts()->update([
            'status' => 'resolved',
            'resolved_at' => now()
        ]);

        $this->auditService->log('resolved', 'ChangeRequest', $changeRequest->id, null, 'Change request resolved: ' . $resolution);
        $this->workflowEngine->trigger('ChangeRequest', 'resolved', $changeRequest);

        return $changeRequest;
    }
}
