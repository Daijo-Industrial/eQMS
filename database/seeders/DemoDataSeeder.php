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
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // Create demo users with roles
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

        // Create suppliers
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

        // Create parts
        $part1 = Part::updateOrCreate(
            ['part_number' => 'ENG-BRK-001'],
            [
                'name' => 'Front Brake Rotor Assembly',
                'description' => 'Ventilated front brake rotor assembly for passenger vehicle platform.',
                'status' => 'active',
                'owner_id' => $engineer->id,
                'supplier_id' => $supplier1->id,
            ]
        );

        $part2 = Part::updateOrCreate(
            ['part_number' => 'ENG-SUS-002'],
            [
                'name' => 'Control Arm - Lower Front',
                'description' => 'Lower front control arm, forged aluminum with bushing mounts.',
                'status' => 'active',
                'owner_id' => $engineer->id,
                'supplier_id' => $supplier2->id,
            ]
        );

        $part3 = Part::updateOrCreate(
            ['part_number' => 'ENG-ENG-003'],
            [
                'name' => 'Intake Manifold Gasket',
                'description' => 'Multi-layer steel intake manifold gasket for V6 engine platform.',
                'status' => 'draft',
                'owner_id' => $engineer->id,
            ]
        );

        // Create drawings for Part 1
        $drawing1 = Drawing::updateOrCreate(
            ['drawing_number' => 'DWG-BRK-001-A'],
            [
                'part_id' => $part1->id,
                'title' => 'Front Brake Rotor - Main Assembly',
                'description' => 'Full assembly drawing showing rotor dimensions, vane geometry, and hub interface.',
                'status' => 'active',
                'owner_id' => $engineer->id,
            ]
        );

        DrawingRevision::updateOrCreate(
            ['drawing_id' => $drawing1->id, 'revision' => 'A'],
            [
                'effective_date' => now()->subMonths(6),
                'status' => 'superseded',
                'approval_state' => 'approved',
                'uploaded_by' => $engineer->id,
                'notes' => 'Initial release.',
            ]
        );

        $drawingRev = DrawingRevision::updateOrCreate(
            ['drawing_id' => $drawing1->id, 'revision' => 'B'],
            [
                'effective_date' => now()->subMonth(),
                'status' => 'active',
                'approval_state' => 'approved',
                'uploaded_by' => $engineer->id,
                'notes' => 'Updated vane geometry per thermal analysis results.',
            ]
        );

        // Create characteristics
        Characteristic::updateOrCreate(
            ['part_id' => $part1->id, 'name' => 'Outer Diameter'],
            [
                'drawing_revision_id' => $drawingRev->id,
                'type' => 'key',
                'specification' => '330.0 mm',
                'tolerance' => '±0.05 mm',
                'measurement_method' => 'CMM',
            ]
        );

        Characteristic::updateOrCreate(
            ['part_id' => $part1->id, 'name' => 'Disc Thickness'],
            [
                'drawing_revision_id' => $drawingRev->id,
                'type' => 'key',
                'specification' => '30.0 mm',
                'tolerance' => '±0.02 mm',
                'measurement_method' => 'Micrometer',
            ]
        );

        Characteristic::updateOrCreate(
            ['part_id' => $part1->id, 'name' => 'Runout'],
            [
                'drawing_revision_id' => $drawingRev->id,
                'type' => 'key',
                'specification' => '< 0.03 mm',
                'tolerance' => 'Max 0.03 mm TIR',
                'measurement_method' => 'Dial Indicator',
            ]
        );

        Characteristic::updateOrCreate(
            ['part_id' => $part1->id, 'name' => 'Surface Finish'],
            [
                'drawing_revision_id' => $drawingRev->id,
                'type' => 'standard',
                'specification' => 'Ra 1.6 µm',
                'tolerance' => 'Max Ra 1.6 µm',
                'measurement_method' => 'Profilometer',
            ]
        );

        // Create DFMEA
        $dfmea1 = Dfmea::updateOrCreate(
            ['part_id' => $part1->id, 'title' => 'Brake Rotor DFMEA'],
            [
                'description' => 'Design Failure Mode and Effects Analysis for the front brake rotor assembly.',
                'status' => 'active',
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

        // Create PFMEA
        $pfmea1 = Pfmea::updateOrCreate(
            ['part_id' => $part1->id, 'title' => 'Brake Rotor Machining PFMEA'],
            [
                'description' => 'Process Failure Mode and Effects Analysis for brake rotor machining operations.',
                'status' => 'active',
                'owner_id' => $qualityEng->id,
            ]
        );

        PfmeaRevision::updateOrCreate(
            ['pfmea_id' => $pfmea1->id, 'revision' => '1'],
            [
                'content' => [
                    'failure_mode' => 'Out of tolerance disc thickness',
                    'effect' => 'Rotor does not meet thickness specification, scrap',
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

        // Create Process Flow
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

        // Create Control Plan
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
                'status' => 'active',
                'approval_state' => 'approved',
                'owner_id' => $qualityEng->id,
            ]
        );

        // Create Work Instructions
        WorkInstruction::updateOrCreate(
            ['part_id' => $part1->id, 'title' => 'Finish Turning Operation - Op 30'],
            [
                'control_plan_id' => $controlPlan->id,
                'description' => 'Work instruction for the finish turning operation on the brake rotor.',
                'revision' => 'B',
                'content' => "1. Mount rotor on fixture using hub bore and bolt circle.\n2. Verify fixture runout < 0.005 mm.\n3. Set tool offset per setup sheet.\n4. Run finish pass at 800 RPM, 0.15 mm/rev feed.\n5. Measure disc thickness at 4 points (90° apart).\n6. Record measurements on SPC chart.\n7. If out of tolerance, adjust offset and re-cut.",
                'status' => 'active',
                'approval_state' => 'approved',
                'locked' => false,
                'owner_id' => $qualityEng->id,
            ]
        );

        // Create PPAP Package for Part 1
        $ppap = PpapPackage::updateOrCreate(
            ['part_id' => $part1->id, 'supplier_id' => $supplier1->id],
            [
                'level' => 3,
                'status' => 'in_progress',
                'submission_date' => now()->subWeeks(2),
                'due_date' => now()->addWeeks(2),
                'notes' => 'Initial PPAP submission for new brake rotor program.',
                'owner_id' => $qualityEng->id,
            ]
        );

        // Create PPAP Elements
        $elementTypes = [
            'design_records' => ['name' => 'Design Records', 'status' => 'approved'],
            'engineering_changes' => ['name' => 'Engineering Change Documents', 'status' => 'approved'],
            'dfmea' => ['name' => 'Design FMEA', 'status' => 'approved'],
            'pfmea' => ['name' => 'Process FMEA', 'status' => 'approved'],
            'process_flow' => ['name' => 'Process Flow Diagram', 'status' => 'approved'],
            'control_plan' => ['name' => 'Control Plan', 'status' => 'under_review'],
            'msa' => ['name' => 'Measurement System Analysis', 'status' => 'under_review'],
            'dimensional_results' => ['name' => 'Dimensional Results', 'status' => 'pending'],
            'material_testing' => ['name' => 'Material / Performance Test Results', 'status' => 'pending'],
            'initial_process_study' => ['name' => 'Initial Process Study', 'status' => 'pending'],
            'qualified_lab_docs' => ['name' => 'Qualified Laboratory Documentation', 'status' => 'approved'],
            'appearance_approval' => ['name' => 'Appearance Approval Report', 'status' => 'not_applicable'],
            'sample_parts' => ['name' => 'Sample Production Parts', 'status' => 'pending'],
            'master_sample' => ['name' => 'Master Sample', 'status' => 'pending'],
            'checking_aids' => ['name' => 'Checking Aids', 'status' => 'approved'],
            'customer_specific' => ['name' => 'Customer-Specific Requirements', 'status' => 'approved'],
            'part_submission_warrant' => ['name' => 'Part Submission Warrant (PSW)', 'status' => 'pending'],
            'bulk_material' => ['name' => 'Bulk Material Requirements Checklist', 'status' => 'not_applicable'],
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
    }
}
