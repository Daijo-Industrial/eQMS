<?php

namespace Database\Seeders;

use App\Models\Workflow;
use App\Models\WorkflowStep;
use Illuminate\Database\Seeder;

class WorkflowSeeder extends Seeder
{
    public function run(): void
    {
        // Main APQP Engineering Change Cascade Workflow
        $workflow = Workflow::updateOrCreate(
            ['name' => 'Engineering Change Cascade'],
            [
                'description' => 'When an engineering drawing is updated, cascades review requirements through the APQP dependency chain: Drawing → DFMEA → PFMEA → Control Plan → Work Instructions → PPAP → Production Release.',
                'trigger_entity_type' => 'DrawingRevision',
                'trigger_event' => 'updated',
                'is_active' => true,
            ]
        );

        $steps = [
            [
                'sequence' => 1,
                'name' => 'Flag DFMEA for Review',
                'description' => 'Mark related DFMEA as requiring review due to drawing change.',
                'action_type' => 'update_status',
                'target_entity_type' => 'Dfmea',
                'target_status' => 'review_required',
                'assignee_role' => 'engineering',
            ],
            [
                'sequence' => 2,
                'name' => 'Flag PFMEA for Update',
                'description' => 'Mark related PFMEA as pending update.',
                'action_type' => 'update_status',
                'target_entity_type' => 'Pfmea',
                'target_status' => 'review_required',
                'assignee_role' => 'quality_engineer',
            ],
            [
                'sequence' => 3,
                'name' => 'Mark Control Plan Outdated',
                'description' => 'Flag associated control plans as outdated.',
                'action_type' => 'update_status',
                'target_entity_type' => 'ControlPlan',
                'target_status' => 'outdated',
                'assignee_role' => 'quality_engineer',
            ],
            [
                'sequence' => 4,
                'name' => 'Lock Work Instructions',
                'description' => 'Lock work instructions to prevent use of outdated documentation.',
                'action_type' => 'lock',
                'target_entity_type' => 'WorkInstruction',
                'target_status' => 'locked',
                'assignee_role' => 'quality_engineer',
            ],
            [
                'sequence' => 5,
                'name' => 'Flag PPAP for Re-submission',
                'description' => 'Mark PPAP packages as requiring re-submission.',
                'action_type' => 'update_status',
                'target_entity_type' => 'PpapPackage',
                'target_status' => 'resubmission_required',
                'assignee_role' => 'quality_engineer',
            ],
            [
                'sequence' => 6,
                'name' => 'Block Production Release',
                'description' => 'Block production release until all upstream artifacts are re-approved.',
                'action_type' => 'block_release',
                'target_entity_type' => 'Part',
                'target_status' => 'release_blocked',
                'assignee_role' => 'quality_engineer',
            ],
        ];

        foreach ($steps as $stepData) {
            WorkflowStep::updateOrCreate(
                [
                    'workflow_id' => $workflow->id,
                    'sequence' => $stepData['sequence'],
                ],
                array_merge($stepData, ['workflow_id' => $workflow->id])
            );
        }

        // PPAP Submission Review Workflow
        $ppapWorkflow = Workflow::updateOrCreate(
            ['name' => 'PPAP Submission Review'],
            [
                'description' => 'When a PPAP package is submitted, routes each element for review and approval.',
                'trigger_entity_type' => 'PpapPackage',
                'trigger_event' => 'submitted',
                'is_active' => true,
            ]
        );

        $ppapSteps = [
            [
                'sequence' => 1,
                'name' => 'Review Design Records',
                'description' => 'Review design records element of the PPAP submission.',
                'action_type' => 'request_review',
                'target_entity_type' => 'PpapElement',
                'target_status' => 'under_review',
                'assignee_role' => 'quality_engineer',
            ],
            [
                'sequence' => 2,
                'name' => 'Review All Elements',
                'description' => 'Review all PPAP elements for completeness and accuracy.',
                'action_type' => 'request_review',
                'target_entity_type' => 'PpapElement',
                'target_status' => 'under_review',
                'assignee_role' => 'quality_engineer',
            ],
            [
                'sequence' => 3,
                'name' => 'Final PPAP Approval',
                'description' => 'Final approval of the complete PPAP package.',
                'action_type' => 'request_approval',
                'target_entity_type' => 'PpapPackage',
                'target_status' => 'pending_approval',
                'assignee_role' => 'quality_engineer',
            ],
        ];

        foreach ($ppapSteps as $stepData) {
            WorkflowStep::updateOrCreate(
                [
                    'workflow_id' => $ppapWorkflow->id,
                    'sequence' => $stepData['sequence'],
                ],
                array_merge($stepData, ['workflow_id' => $ppapWorkflow->id])
            );
        }

        // Change Request Workflow
        $changeWorkflow = Workflow::updateOrCreate(
            ['name' => 'Change Request Processing'],
            [
                'description' => 'When a change request is created, analyzes impact and routes for approval.',
                'trigger_entity_type' => 'ChangeRequest',
                'trigger_event' => 'created',
                'is_active' => true,
            ]
        );

        $changeSteps = [
            [
                'sequence' => 1,
                'name' => 'Impact Analysis',
                'description' => 'Analyze the impact of the change across the dependency chain.',
                'action_type' => 'analyze_impact',
                'target_entity_type' => 'ChangeRequest',
                'target_status' => 'impact_analyzed',
                'assignee_role' => 'engineering',
            ],
            [
                'sequence' => 2,
                'name' => 'Engineering Review',
                'description' => 'Engineering team reviews the change request and impact analysis.',
                'action_type' => 'request_approval',
                'target_entity_type' => 'ChangeRequest',
                'target_status' => 'pending_review',
                'assignee_role' => 'engineering',
            ],
            [
                'sequence' => 3,
                'name' => 'Quality Approval',
                'description' => 'Quality engineer approves the change request.',
                'action_type' => 'request_approval',
                'target_entity_type' => 'ChangeRequest',
                'target_status' => 'pending_approval',
                'assignee_role' => 'quality_engineer',
            ],
        ];

        foreach ($changeSteps as $stepData) {
            WorkflowStep::updateOrCreate(
                [
                    'workflow_id' => $changeWorkflow->id,
                    'sequence' => $stepData['sequence'],
                ],
                array_merge($stepData, ['workflow_id' => $changeWorkflow->id])
            );
        }

        // Standard 6-Gate APQP Lifecycle Workflow
        $apqpWorkflow = Workflow::updateOrCreate(
            ['name' => 'APQP 6-Gate Lifecycle'],
            [
                'description' => 'Configurable 6-gate APQP progression from Planning to Production Release.',
                'trigger_entity_type' => 'PartRevision',
                'trigger_event' => 'created',
                'is_active' => true,
            ]
        );

        $apqpGates = [
            1 => ['name' => 'Gate 1: Planning', 'role' => 'engineering'],
            2 => ['name' => 'Gate 2: Product Design', 'role' => 'engineering'],
            3 => ['name' => 'Gate 3: Process Design', 'role' => 'quality_engineer'],
            4 => ['name' => 'Gate 4: Product & Process Validation', 'role' => 'quality_engineer'],
            5 => ['name' => 'Gate 5: Feedback / Assessment / Corrective Action', 'role' => 'quality_engineer'],
            6 => ['name' => 'Gate 6: Production Release', 'role' => 'quality_engineer'],
        ];

        foreach ($apqpGates as $seq => $gate) {
            WorkflowStep::updateOrCreate(
                ['workflow_id' => $apqpWorkflow->id, 'sequence' => $seq],
                [
                    'workflow_id' => $apqpWorkflow->id,
                    'sequence' => $seq,
                    'name' => $gate['name'],
                    'action_type' => 'apqp_gate',
                    'target_entity_type' => 'PartRevision',
                    'target_status' => 'approved',
                    'assignee_role' => $gate['role'],
                ]
            );
        }
    }
}
