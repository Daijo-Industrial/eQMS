<?php

namespace App\Services;

use App\Models\ChangeRequest;
use Illuminate\Database\Eloquent\Collection;

class ChangeRequestService
{
    protected AuditService $auditService;
    protected WorkflowEngine $workflowEngine;

    public function __construct(AuditService $auditService, WorkflowEngine $workflowEngine)
    {
        $this->auditService = $auditService;
        $this->workflowEngine = $workflowEngine;
    }

    public function create(array $data): ChangeRequest
    {
        $data['user_id'] = auth()->id();
        $data['status'] = 'open';
        $changeRequest = ChangeRequest::create($data);

        $this->auditService->log('created', 'ChangeRequest', $changeRequest->id, null, 'Change request initiated');
        $this->workflowEngine->trigger('ChangeRequest', 'created', $changeRequest);

        return $changeRequest;
    }

    public function analyzeImpact(ChangeRequest $changeRequest): Collection
    {
        // Uses the WorkflowEngine to analyze impacts
        $impacts = $this->workflowEngine->propagateImpact('ChangeRequest', $changeRequest->id);
        
        // Convert to a Collection of models
        return new Collection($impacts);
    }

    public function resolve(ChangeRequest $changeRequest, string $resolution): ChangeRequest
    {
        $changeRequest->update([
            'status' => 'resolved',
            'resolution' => $resolution,
            'resolved_at' => now(),
            'resolved_by' => auth()->id()
        ]);

        $this->auditService->log('resolved', 'ChangeRequest', $changeRequest->id, null, 'Change request resolved: ' . $resolution);
        $this->workflowEngine->trigger('ChangeRequest', 'resolved', $changeRequest);

        return $changeRequest;
    }
}
