<?php

namespace Database\Seeders;

use App\Models\Characteristic;
use App\Models\ControlPlan;
use App\Models\Dfmea;
use App\Models\DfmeaRevision;
use App\Models\Drawing;
use App\Models\DrawingRevision;
use App\Models\Part;
use App\Models\Pfmea;
use App\Models\PfmeaRevision;
use App\Models\PpapElement;
use App\Models\PpapPackage;
use App\Models\ProcessFlow;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Models\WorkInstruction;
use App\Models\ChangeRequest;
use App\Models\ChangeRequestImpact;
use App\Models\Approval;
use App\Models\SupplierSubmission;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create Demo Users with Roles
        $adminRole = Role::where('name', 'admin')->first();
        $engineeringRole = Role::where('name', 'engineering')->first();
        $qualityRole = Role::where('name', 'quality_engineer')->first();
        $productionRole = Role::where('name', 'production')->first();

        $admin = User::updateOrCreate(
            ['email' => 'admin@eqms.local'],
            [
                'name' => 'System Administrator',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $admin->roles()->syncWithoutDetaching([$adminRole->id]);

        $engineer = User::updateOrCreate(
            ['email' => 'engineer@eqms.local'],
            [
                'name' => 'John Engineer',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $engineer->roles()->syncWithoutDetaching([$engineeringRole->id]);

        $qualityEng = User::updateOrCreate(
            ['email' => 'quality@eqms.local'],
            [
                'name' => 'Sarah Quality',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $qualityEng->roles()->syncWithoutDetaching([$qualityRole->id]);

        $production = User::updateOrCreate(
            ['email' => 'production@eqms.local'],
            [
                'name' => 'Mike Production',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $production->roles()->syncWithoutDetaching([$productionRole->id]);

        $supplierRole = Role::where('name', 'supplier')->first();
        $supplierUser = User::updateOrCreate(
            ['email' => 'supplier@eqms.local'],
            [
                'name' => 'Acme Supplier User',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        if ($supplierRole) {
            $supplierUser->roles()->syncWithoutDetaching([$supplierRole->id]);
        }

        // 2. Create Suppliers
        $supplier1 = Supplier::updateOrCreate(
            ['code' => 'SUP-001'],
            [
                'name' => 'Precision Parts Inc.',
                'contact_name' => 'Bob Smith',
                'contact_email' => 'bob@precisionparts.com',
                'contact_phone' => '+1-555-0101',
                'address' => '123 Manufacturing Blvd, Detroit, MI 48201',
                'status' => 'active',
            ]
        );

        $supplier2 = Supplier::updateOrCreate(
            ['code' => 'SUP-002'],
            [
                'name' => 'Advanced Materials Co.',
                'contact_name' => 'Jane Doe',
                'contact_email' => 'jane@advmaterials.com',
                'contact_phone' => '+1-555-0202',
                'address' => '456 Industrial Park, Toledo, OH 43604',
                'status' => 'active',
            ]
        );

        // 3. Create Parts
        // Part 1: Active
        $part1 = Part::updateOrCreate(
            ['part_number' => 'ENG-BRK-001'],
            [
                'name' => 'Front Brake Rotor Assembly',
                'description' => 'Ventilated front brake rotor assembly for passenger vehicle platform.',
                'revision' => 'B.1',
                'status' => 'active',
                'owner_id' => $engineer->id,
                'supplier_id' => $supplier1->id,
            ]
        );

        // Part 2: Active
        $part2 = Part::updateOrCreate(
            ['part_number' => 'ENG-SUS-002'],
            [
                'name' => 'Control Arm - Lower Front',
                'description' => 'Lower front control arm, forged aluminum with bushing mounts.',
                'revision' => 'A.2',
                'status' => 'active',
                'owner_id' => $engineer->id,
                'supplier_id' => $supplier2->id,
            ]
        );

        // Part 3: Draft (Ready for Initial Approval Submission test!)
        $part3 = Part::updateOrCreate(
            ['part_number' => 'ENG-MAN-003'],
            [
                'name' => 'Intake Manifold Gasket',
                'description' => 'Multi-layer steel intake manifold gasket for V6 engine platform.',
                'revision' => 'A.1',
                'status' => 'draft',
                'owner_id' => $engineer->id,
                'supplier_id' => $supplier1->id,
            ]
        );

        // Part 4: Pending Approval (Pending in /approvals queue)
        $part4 = Part::updateOrCreate(
            ['part_number' => 'ENG-TUR-004'],
            [
                'name' => 'Turbocharger Turbine Housing',
                'description' => 'High-nickel ductile iron turbine housing with integrated wastegate.',
                'revision' => 'A.1',
                'status' => 'pending_approval',
                'owner_id' => $engineer->id,
                'supplier_id' => $supplier2->id,
            ]
        );

        // 4. Create Drawings & Revisions
        // Drawing 1 (for Part 1): Active
        $drawing1 = Drawing::updateOrCreate(
            ['drawing_number' => 'DWG-BRK-001-A'],
            [
                'part_id' => $part1->id,
                'title' => 'Front Brake Rotor - Main Blueprint',
                'status' => 'active',
                'owner_id' => $engineer->id,
            ]
        );

        DrawingRevision::updateOrCreate(
            ['drawing_id' => $drawing1->id, 'revision' => 'A.1'],
            [
                'file_path' => 'drawings/brake_rotor_rev_a.pdf',
                'file_name' => 'brake_rotor_rev_a.pdf',
                'file_size' => 1024500,
                'effective_date' => now()->subMonths(6),
                'status' => 'superseded',
                'approval_state' => 'approved',
                'uploaded_by' => $engineer->id,
                'notes' => 'Initial release.',
            ]
        );

        $drawingRev1 = DrawingRevision::updateOrCreate(
            ['drawing_id' => $drawing1->id, 'revision' => 'B.1'],
            [
                'file_path' => 'drawings/brake_rotor_rev_b.pdf',
                'file_name' => 'brake_rotor_rev_b.pdf',
                'file_size' => 1148500,
                'effective_date' => now()->subMonth(),
                'status' => 'active',
                'approval_state' => 'approved',
                'uploaded_by' => $engineer->id,
                'notes' => 'Updated vane geometry per thermal analysis results.',
            ]
        );

        // Drawing 2 (for Part 2): Active
        $drawing2 = Drawing::updateOrCreate(
            ['drawing_number' => 'DWG-SUS-002-A'],
            [
                'part_id' => $part2->id,
                'title' => 'Lower Control Arm Blueprint',
                'status' => 'active',
                'owner_id' => $engineer->id,
            ]
        );

        $drawingRev2 = DrawingRevision::updateOrCreate(
            ['drawing_id' => $drawing2->id, 'revision' => 'A.2'],
            [
                'file_path' => 'drawings/control_arm_rev_a2.pdf',
                'file_name' => 'control_arm_rev_a2.pdf',
                'file_size' => 845200,
                'effective_date' => now()->subWeeks(3),
                'status' => 'active',
                'approval_state' => 'approved',
                'uploaded_by' => $engineer->id,
                'notes' => 'Forging grain alignment clarification.',
            ]
        );

        // Drawing 3 (for Part 4): Pending Approval
        $drawing3 = Drawing::updateOrCreate(
            ['drawing_number' => 'DWG-TUR-004-A'],
            [
                'part_id' => $part4->id,
                'title' => 'Turbine Housing Machining Print',
                'status' => 'pending_approval',
                'owner_id' => $engineer->id,
            ]
        );

        DrawingRevision::updateOrCreate(
            ['drawing_id' => $drawing3->id, 'revision' => 'A.1'],
            [
                'file_path' => 'drawings/turbine_housing_rev_a.pdf',
                'file_name' => 'turbine_housing_rev_a.pdf',
                'file_size' => 1250000,
                'status' => 'pending',
                'approval_state' => 'pending',
                'uploaded_by' => $engineer->id,
                'notes' => 'Draft machining drawing submitted for initial sign-off.',
            ]
        );

        // 5. Create Key Characteristics (KCC/KPC)
        Characteristic::updateOrCreate(
            ['part_id' => $part1->id, 'name' => 'Outer Diameter'],
            [
                'drawing_revision_id' => $drawingRev1->id,
                'type' => 'key',
                'specification' => '330.0 mm',
                'tolerance' => '±0.05 mm',
                'measurement_method' => 'CMM Gauge',
                'notes' => 'KPC Critical Safety Feature',
            ]
        );

        Characteristic::updateOrCreate(
            ['part_id' => $part1->id, 'name' => 'Disc Thickness'],
            [
                'drawing_revision_id' => $drawingRev1->id,
                'type' => 'key',
                'specification' => '30.0 mm',
                'tolerance' => '±0.02 mm',
                'measurement_method' => 'Digital Micrometer',
                'notes' => 'KPC Wear Limit Feature',
            ]
        );

        Characteristic::updateOrCreate(
            ['part_id' => $part1->id, 'name' => 'Runout'],
            [
                'drawing_revision_id' => $drawingRev1->id,
                'type' => 'key',
                'specification' => '< 0.03 mm',
                'tolerance' => 'Max 0.03 mm TIR',
                'measurement_method' => 'Dial Indicator on V-blocks',
                'notes' => 'KPC Braking Pulsation Control',
            ]
        );

        Characteristic::updateOrCreate(
            ['part_id' => $part1->id, 'name' => 'Surface Finish'],
            [
                'drawing_revision_id' => $drawingRev1->id,
                'type' => 'standard',
                'specification' => 'Ra 1.6 µm',
                'tolerance' => 'Max Ra 1.6 µm',
                'measurement_method' => 'Profilometer',
            ]
        );

        Characteristic::updateOrCreate(
            ['part_id' => $part2->id, 'name' => 'Bushing Hole Distance'],
            [
                'drawing_revision_id' => $drawingRev2->id,
                'type' => 'key',
                'specification' => '420.0 mm',
                'tolerance' => '±0.10 mm',
                'measurement_method' => 'CMM Check',
                'notes' => 'KPC Suspension Geometry Feature',
            ]
        );

        // 6. Create Engineering Change Requests (ECRs) & Auto-Populate Impacts
        // ECR 1: Pending Approval for Part 1
        $ecr1 = ChangeRequest::updateOrCreate(
            ['title' => 'Modify Rotor Vane Cooling Passages & Thickness Tolerance'],
            [
                'affected_entity_type' => 'App\Models\Part',
                'affected_entity_id' => $part1->id,
                'description' => 'Engineering change to update cooling vane wall thickness from 3.0mm to 3.5mm to eliminate micro-fractures during severe thermal cycling tests.',
                'priority' => 'high',
                'status' => 'pending',
                'initiator_id' => $engineer->id,
            ]
        );

        // ECR 2: Approved / Resolved for Part 2
        $ecr2 = ChangeRequest::updateOrCreate(
            ['title' => 'Control Arm Bushing Mount Chamfer Update'],
            [
                'affected_entity_type' => 'App\Models\Part',
                'affected_entity_id' => $part2->id,
                'description' => 'Add 1.5mm x 45° chamfer on bushing press bore to ease assembly.',
                'priority' => 'medium',
                'status' => 'resolved',
                'resolution' => 'Approved by Quality and Production. Chamfer updated in Rev A.2 blueprint.',
                'resolved_at' => now()->subDays(2),
                'initiator_id' => $engineer->id,
            ]
        );

        // Populate change_request_impacts for ECR 1
        ChangeRequestImpact::updateOrCreate(
            ['change_request_id' => $ecr1->id, 'entity_type' => 'Drawing', 'entity_id' => $drawing1->id],
            [
                'impact_description' => 'Drawing DWG-BRK-001-A requires Rev C.1 blueprint update for vane wall geometry.',
                'status' => 'pending',
            ]
        );

        ChangeRequestImpact::updateOrCreate(
            ['change_request_id' => $ecr1->id, 'entity_type' => 'DFMEA', 'entity_id' => 1],
            [
                'impact_description' => 'DFMEA RPN recalculation required for thermal stress failure mode.',
                'status' => 'pending',
            ]
        );

        ChangeRequestImpact::updateOrCreate(
            ['change_request_id' => $ecr1->id, 'entity_type' => 'WorkInstruction', 'entity_id' => 1],
            [
                'impact_description' => 'Work Instruction Op 30 auto-locked on shopfloor pending blueprint release.',
                'status' => 'pending',
            ]
        );

        // Populate change_request_impacts for ECR 2
        ChangeRequestImpact::updateOrCreate(
            ['change_request_id' => $ecr2->id, 'entity_type' => 'Drawing', 'entity_id' => $drawing2->id],
            [
                'impact_description' => 'Drawing DWG-SUS-002-A updated to Rev A.2.',
                'status' => 'resolved',
                'resolved_at' => now()->subDays(2),
            ]
        );

        // 7. Create Pending Approvals Queue Items in /approvals
        // Approval 1: ECR 1 (Assigned to Sarah Quality)
        $ecr1->approvals()->updateOrCreate(
            ['title' => 'ECR Approval: Modify Rotor Vane Cooling Passages'],
            [
                'requested_by' => $engineer->id,
                'assigned_to' => $qualityEng->id,
                'status' => 'pending',
            ]
        );

        // Approval 2: Part 4 Initial Release (Assigned to Sarah Quality)
        $part4->approvals()->updateOrCreate(
            ['title' => 'Initial Release Approval: ENG-TUR-004'],
            [
                'requested_by' => $engineer->id,
                'assigned_to' => $qualityEng->id,
                'status' => 'pending',
            ]
        );

        // Approval 3: Drawing 3 Initial Release (Assigned to Sarah Quality)
        $drawing3->approvals()->updateOrCreate(
            ['title' => 'Initial Release Approval: DWG-TUR-004-A'],
            [
                'requested_by' => $engineer->id,
                'assigned_to' => $qualityEng->id,
                'status' => 'pending',
            ]
        );

        // 8. Create Quality Artifacts (DFMEA, PFMEA, Process Flow, Control Plan, Work Instructions, PPAP)
        $dfmea1 = Dfmea::updateOrCreate(
            ['part_id' => $part1->id, 'title' => 'Brake Rotor DFMEA'],
            [
                'description' => 'Design Failure Mode and Effects Analysis for the front brake rotor assembly.',
                'status' => 'review_required',
                'owner_id' => $engineer->id,
            ]
        );

        DfmeaRevision::updateOrCreate(
            ['dfmea_id' => $dfmea1->id, 'revision' => '1'],
            [
                'content' => [
                    'failure_mode' => 'Rotor cracking under thermal stress',
                    'effect' => 'Reduced braking performance, potential brake failure',
                    'cause' => 'Insufficient material thickness or improper vane design',
                ],
                'severity' => 9,
                'occurrence' => 3,
                'detection' => 4,
                'rpn' => 108,
                'recommended_actions' => 'Increase minimum thickness specification. Add thermal cycling test to DVP&R.',
                'status' => 'active',
                'approval_state' => 'approved',
                'effective_date' => now()->subMonths(3),
                'reviewed_by' => $qualityEng->id,
            ]
        );

        $pfmea1 = Pfmea::updateOrCreate(
            ['part_id' => $part1->id, 'title' => 'Brake Rotor Machining PFMEA'],
            [
                'description' => 'Process Failure Mode and Effects Analysis for brake rotor machining operations.',
                'status' => 'review_required',
                'owner_id' => $qualityEng->id,
            ]
        );

        PfmeaRevision::updateOrCreate(
            ['pfmea_id' => $pfmea1->id, 'revision' => '1'],
            [
                'content' => [
                    'failure_mode' => 'Rotor does not meet thickness specification, scrap',
                    'effect' => 'Scrap part or excessive vibration on vehicle',
                    'cause' => 'Tool wear, improper machine setup',
                ],
                'process_step' => 'Finish Turning - Op 30',
                'severity' => 7,
                'occurrence' => 4,
                'detection' => 3,
                'rpn' => 84,
                'recommended_actions' => 'Implement SPC on thickness. Add tool life monitoring.',
                'status' => 'active',
                'approval_state' => 'approved',
                'effective_date' => now()->subMonths(2),
                'reviewed_by' => $qualityEng->id,
            ]
        );

        ProcessFlow::updateOrCreate(
            ['part_id' => $part1->id, 'title' => 'Brake Rotor Manufacturing Process Flow'],
            [
                'description' => 'Complete manufacturing process flow for the front brake rotor.',
                'revision' => 'B',
                'content' => [
                    ['step' => 1, 'operation' => 'Receive Casting', 'type' => 'receive'],
                    ['step' => 2, 'operation' => 'Incoming Inspection', 'type' => 'inspection'],
                    ['step' => 3, 'operation' => 'Rough Turning - Op 10', 'type' => 'operation'],
                    ['step' => 4, 'operation' => 'Semi-Finish Turning - Op 20', 'type' => 'operation'],
                    ['step' => 5, 'operation' => 'Finish Turning - Op 30', 'type' => 'operation'],
                    ['step' => 6, 'operation' => 'Drilling - Op 40', 'type' => 'operation'],
                    ['step' => 7, 'operation' => 'Balancing', 'type' => 'operation'],
                    ['step' => 8, 'operation' => 'Final Inspection', 'type' => 'inspection'],
                    ['step' => 9, 'operation' => 'Packaging & Ship', 'type' => 'ship'],
                ],
                'status' => 'active',
                'approval_state' => 'approved',
                'owner_id' => $qualityEng->id,
            ]
        );

        $controlPlan = ControlPlan::updateOrCreate(
            ['part_id' => $part1->id, 'title' => 'Brake Rotor Production Control Plan'],
            [
                'description' => 'Production control plan for the front brake rotor assembly.',
                'revision' => 'B',
                'content' => [
                    [
                        'operation' => 'Finish Turning - Op 30',
                        'characteristic' => 'Disc Thickness',
                        'specification' => '30.0 ±0.02 mm',
                        'method' => 'Micrometer',
                        'frequency' => 'Every 10th part',
                        'control_method' => 'SPC - Xbar-R Chart',
                        'reaction_plan' => 'Stop production, adjust tool offset, re-verify 5 consecutive parts',
                    ],
                    [
                        'operation' => 'Final Inspection',
                        'characteristic' => 'Runout',
                        'specification' => '< 0.03 mm TIR',
                        'method' => 'Dial Indicator on V-blocks',
                        'frequency' => '100% inspection',
                        'control_method' => 'Go/No-Go',
                        'reaction_plan' => 'Reject part, investigate machine spindle',
                    ],
                ],
                'status' => 'outdated',
                'approval_state' => 'approved',
                'owner_id' => $qualityEng->id,
            ]
        );

        WorkInstruction::updateOrCreate(
            ['part_id' => $part1->id, 'title' => 'Finish Turning Operation - Op 30'],
            [
                'control_plan_id' => $controlPlan->id,
                'description' => 'Work instruction for the finish turning operation on the brake rotor.',
                'revision' => 'B',
                'content' => "1. Mount rotor on fixture using hub bore and bolt circle.\n2. Verify fixture runout < 0.005 mm.\n3. Set tool offset per setup sheet.\n4. Run finish pass at 800 RPM, 0.15 mm/rev feed.\n5. Measure disc thickness at 4 points (90° apart).\n6. Record measurements on SPC chart.\n7. If out of tolerance, adjust offset and re-cut.",
                'status' => 'review_required',
                'approval_state' => 'approved',
                'locked' => true,
                'locked_reason' => 'Upstream engineering change request pending (ECR-2026-001)',
                'owner_id' => $qualityEng->id,
            ]
        );

        $ppap = PpapPackage::updateOrCreate(
            ['part_id' => $part1->id, 'supplier_id' => $supplier1->id],
            [
                'level' => 3,
                'status' => 'review_required',
                'submission_date' => now()->subWeeks(2),
                'due_date' => now()->addWeeks(2),
                'notes' => 'PPAP submission for brake rotor program.',
                'owner_id' => $qualityEng->id,
            ]
        );

        $elementTypes = [
            'design_records' => ['name' => 'Design Records', 'status' => 'approved'],
            'engineering_changes' => ['name' => 'Engineering Change Documents', 'status' => 'under_review'],
            'dfmea' => ['name' => 'Design FMEA', 'status' => 'under_review'],
            'pfmea' => ['name' => 'Process FMEA', 'status' => 'under_review'],
            'process_flow' => ['name' => 'Process Flow Diagram', 'status' => 'approved'],
            'control_plan' => ['name' => 'Control Plan', 'status' => 'under_review'],
            'msa' => ['name' => 'Measurement System Analysis', 'status' => 'under_review'],
            'dimensional_results' => ['name' => 'Dimensional Results', 'status' => 'pending'],
            'material_testing' => ['name' => 'Material / Performance Test Results', 'status' => 'pending'],
            'initial_process_study' => ['name' => 'Initial Process Study', 'status' => 'pending'],
            'qualified_lab_docs' => ['name' => 'Qualified Laboratory Documentation', 'status' => 'approved'],
            'appearance_approval' => ['name' => 'Appearance Approval Report', 'status' => 'waived'],
            'sample_parts' => ['name' => 'Sample Production Parts', 'status' => 'pending'],
            'master_sample' => ['name' => 'Master Sample', 'status' => 'pending'],
            'checking_aids' => ['name' => 'Checking Aids', 'status' => 'approved'],
            'customer_specific' => ['name' => 'Customer-Specific Requirements', 'status' => 'approved'],
            'part_submission_warrant' => ['name' => 'Part Submission Warrant (PSW)', 'status' => 'pending'],
            'bulk_material' => ['name' => 'Bulk Material Requirements Checklist', 'status' => 'waived'],
        ];

        foreach ($elementTypes as $type => $info) {
            PpapElement::updateOrCreate(
                ['ppap_package_id' => $ppap->id, 'element_type' => $type],
                [
                    'element_name' => $info['name'],
                    'approval_status' => $info['status'],
                    'reviewer_id' => $qualityEng->id,
                ]
            );
        }

        // 9. Create Demo Supplier Submissions
        SupplierSubmission::updateOrCreate(
            ['ppap_package_id' => $ppap->id, 'revision' => 'Rev A'],
            [
                'supplier_id' => $supplier1->id,
                'status' => 'submitted',
                'submitted_by' => $supplierUser->id,
                'comments' => 'Initial Level 3 PPAP submission package containing DFMEA, PFMEA, Control Plan and Dimensional Results.',
                'submitted_at' => now()->subDays(3),
            ]
        );

        SupplierSubmission::updateOrCreate(
            ['ppap_package_id' => $ppap->id, 'revision' => 'Rev B-Draft'],
            [
                'supplier_id' => $supplier1->id,
                'status' => 'approved',
                'submitted_by' => $supplierUser->id,
                'reviewed_by' => $qualityEng->id,
                'comments' => 'Updated material certs and lab test documentation.',
                'submitted_at' => now()->subDays(10),
                'reviewed_at' => now()->subDays(5),
            ]
        );
    }
}
