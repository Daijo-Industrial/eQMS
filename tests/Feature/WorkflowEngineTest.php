<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Part;
use App\Models\Drawing;
use App\Models\Dfmea;
use App\Models\Pfmea;
use App\Models\ProcessFlow;
use App\Models\ControlPlan;
use App\Models\WorkInstruction;
use App\Models\PpapPackage;
use App\Services\WorkflowEngine;
use App\Services\AuditService;

class WorkflowEngineTest extends TestCase
{
    protected WorkflowEngine $workflowEngine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->workflowEngine = new WorkflowEngine(new AuditService());
    }

    public function test_can_release_production_returns_blockers_when_entities_unapproved()
    {
        $part = new Part([
            'number' => 'PART-100',
            'name' => 'Test Bracket',
            'status' => 'draft'
        ]);

        $result = $this->workflowEngine->canReleaseProduction($part);

        $this::assertFalse($result['can_release']);
        $this::assertNotEmpty($result['blockers']);
    }
}
