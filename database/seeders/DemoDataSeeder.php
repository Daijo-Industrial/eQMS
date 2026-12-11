<?php

namespace Database\Seeders;

use App\Enums\RevisionState;
use App\Models\ChangeRequest;
use App\Models\ChangeRequestImpact;
use App\Models\Characteristic;
use App\Models\CharacteristicLink;
use App\Models\ControlPlan;
use App\Models\Customer;
use App\Models\Dfmea;
use App\Models\DfmeaRevision;
use App\Models\Drawing;
use App\Models\DrawingRevision;
use App\Models\Part;
use App\Models\PartBomItem;
use App\Models\PartRevision;
use App\Models\Pfmea;
use App\Models\PfmeaRevision;
use App\Models\PpapPackage;
use App\Models\ProcessFlow;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\SupplierSubmission;
use App\Models\User;
use App\Models\WorkInstruction;
use App\Services\DependencyGraphService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Suppliers first so the demo Supplier user can be bound to supplier_id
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

        // 2. Seed Customers with CSR Profiles & PPAP submission matrices
        $customer1 = Customer::updateOrCreate(
            ['code' => 'OEM-APEX'],
            [
                'name' => 'Apex Automotive Tier-1',
                'contact_name' => 'Elena Carter',
                'contact_email' => 'sqe@apexauto.example',
                'contact_phone' => '+1-555-0301',
                'address' => '900 Assembly Way, Dearborn, MI 48120',
                'status' => 'active',
                'notes' => 'Requires Level 3 default submission with IMDS declaration and Cpk/Ppk evidence.',
                'ppap_config' => [
                    'default_submission_level' => 3,
                    'ppk_threshold' => 1.67,
                    'cpk_threshold' => 1.33,
                    'psw_format' => 'AIAG 4th Ed + Apex Cover',
                    'imds_required' => true,
                    'csr_notes' => 'Submit IMDS ID on Element 18 PSW. Annual requalification required.',
                    'level_3' => [
                        13 => 'waived',
                    ],
                ],
            ]
        );

        $customer2 = Customer::updateOrCreate(
            ['code' => 'OEM-NOVA'],
            [
                'name' => 'Nova Mobility Systems',
                'contact_name' => 'Marcus Chen',
                'contact_email' => 'quality@novamobility.example',
                'contact_phone' => '+1-555-0402',
                'address' => '400 Mobility Drive, Columbus, OH 43215',
                'status' => 'active',
                'notes' => 'Level 2 default submission for established platforms.',
                'ppap_config' => [
                    'default_submission_level' => 2,
                    'ppk_threshold' => 1.67,
                    'cpk_threshold' => 1.33,
                    'psw_format' => 'AIAG 4th Ed Standard',
                    'imds_required' => false,
                    'csr_notes' => 'Retain full supporting data on site for 15 years.',
                ],
            ]
        );

        // 3. Create Demo Users with Roles (binding supplier_id for supplier isolation)
        $adminRole = Role::where('name', 'admin')->first();
        $engineeringRole = Role::where('name', 'engineering')->first();
        $qualityRole = Role::where('name', 'quality_engineer')->first();
        $productionRole = Role::where('name', 'production')->first();
        $supplierRole = Role::where('name', 'supplier')->first();

        $admin = User::updateOrCreate(
            ['email' => 'admin@eqms.local'],
            [
                'name' => 'System Administrator',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        if ($adminRole) {
            $admin->roles()->syncWithoutDetaching([$adminRole->id]);
        }

        $engineer = User::updateOrCreate(
            ['email' => 'engineer@eqms.local'],
            [
                'name' => 'John Engineer',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        if ($engineeringRole) {
            $engineer->roles()->syncWithoutDetaching([$engineeringRole->id]);
        }

        $qualityEng = User::updateOrCreate(
            ['email' => 'quality@eqms.local'],
            [
                'name' => 'Sarah Quality',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        if ($qualityRole) {
            $qualityEng->roles()->syncWithoutDetaching([$qualityRole->id]);
        }

        $production = User::updateOrCreate(
            ['email' => 'production@eqms.local'],
            [
                'name' => 'Mike Production',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        if ($productionRole) {
            $production->roles()->syncWithoutDetaching([$productionRole->id]);
        }

        $supplierUser = User::updateOrCreate(
            ['email' => 'supplier@eqms.local'],
            [
                'name' => 'Precision Parts Portal User',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'supplier_id' => $supplier1->id,
            ]
        );
        if ($supplierRole) {
            $supplierUser->roles()->syncWithoutDetaching([$supplierRole->id]);
        }

        // 4. Create Parts & PartRevisions (with APQP gates)
        $part1 = Part::updateOrCreate(
            ['part_number' => 'ENG-BRK-001'],
            [
                'name' => 'Front Brake Rotor Assembly',
                'model' => 'VX-2026',
                'revision' => 'B.1',
                'status' => 'active',
                'owner_id' => $engineer->id,
                'supplier_id' => $supplier1->id,
                'customer_id' => $customer1->id,
                'customer_part_number' => 'APX-88420-FR',
                'effective_date' => now()->subMonth(),
            ]
        );

        $part1Rev = PartRevision::updateOrCreate(
            ['part_id' => $part1->id, 'revision' => 'B.1'],
            [
                'state' => RevisionState::RELEASED->value,
                'effective_at' => now()->subMonth(),
                'released_by' => $qualityEng->id,
                'created_by' => $engineer->id,
                'change_summary' => 'Released vane geometry update per thermal analysis.',
            ]
        );
        $part1Rev->initializeApqpGates();

        $part2 = Part::updateOrCreate(
            ['part_number' => 'ENG-SUS-002'],
            [
                'name' => 'Control Arm - Lower Front',
                'model' => 'NV-2026',
                'revision' => 'A.2',
                'status' => 'active',
                'owner_id' => $engineer->id,
                'supplier_id' => $supplier2->id,
                'customer_id' => $customer2->id,
                'customer_part_number' => 'NVA-31045-CA',
                'effective_date' => now()->subWeeks(3),
            ]
        );

        $part2Rev = PartRevision::updateOrCreate(
            ['part_id' => $part2->id, 'revision' => 'A.2'],
            [
                'state' => RevisionState::RELEASED->value,
                'effective_at' => now()->subWeeks(3),
                'released_by' => $qualityEng->id,
                'created_by' => $engineer->id,
                'change_summary' => 'Bushing mount chamfer update released.',
            ]
        );
        $part2Rev->initializeApqpGates();

        $part3 = Part::updateOrCreate(
            ['part_number' => 'ENG-MAN-003'],
            [
                'name' => 'Intake Manifold Gasket',
                'model' => 'VX-2026',
                'revision' => 'A.1',
                'status' => 'draft',
                'owner_id' => $engineer->id,
                'supplier_id' => $supplier1->id,
                'customer_id' => $customer1->id,
                'customer_part_number' => 'APX-11200-IMG',
            ]
        );

        $part3Rev = PartRevision::updateOrCreate(
            ['part_id' => $part3->id, 'revision' => 'A.1'],
            [
                'state' => RevisionState::DRAFT->value,
                'created_by' => $engineer->id,
                'change_summary' => 'Initial draft revision for NPD launch.',
            ]
        );
        $part3Rev->initializeApqpGates();

        $part4 = Part::updateOrCreate(
            ['part_number' => 'ENG-TUR-004'],
            [
                'name' => 'Turbocharger Turbine Housing',
                'model' => 'NV-2026',
                'revision' => 'A.1',
                'status' => 'pending_approval',
                'owner_id' => $engineer->id,
                'supplier_id' => $supplier2->id,
                'customer_id' => $customer2->id,
                'customer_part_number' => 'NVA-55210-TH',
            ]
        );

        $part4Rev = PartRevision::updateOrCreate(
            ['part_id' => $part4->id, 'revision' => 'A.1'],
            [
                'state' => RevisionState::IN_REVIEW->value,
                'created_by' => $engineer->id,
                'change_summary' => 'Submitted for initial approval sign-off.',
            ]
        );
        $part4Rev->initializeApqpGates();

        // Tier-3 purchased child component for BOM demo on Part 1
        $childCasting = Part::updateOrCreate(
            ['part_number' => 'T3-CST-005'],
            [
                'name' => 'Raw Ductile Iron Rotor Casting',
                'model' => 'VX-2026',
                'revision' => 'A.1',
                'status' => 'active',
                'owner_id' => $engineer->id,
                'supplier_id' => $supplier1->id,
            ]
        );

        $childCastingRev = PartRevision::updateOrCreate(
            ['part_id' => $childCasting->id, 'revision' => 'A.1'],
            [
                'state' => RevisionState::RELEASED->value,
                'effective_at' => now()->subMonths(2),
                'released_by' => $qualityEng->id,
                'created_by' => $engineer->id,
                'change_summary' => 'Released Tier-3 casting baseline.',
            ]
        );

        // Optional commercial fastener child for BOM demo
        $childBolt = Part::updateOrCreate(
            ['part_number' => 'T3-BLT-006'],
            [
                'name' => 'Rotor Retaining Screw M8',
                'model' => 'VX-2026',
                'revision' => 'A.1',
                'status' => 'active',
                'owner_id' => $engineer->id,
                'supplier_id' => $supplier2->id,
            ]
        );

        // BOM Hierarchy links on Parent Part 1 Rev B.1
        PartBomItem::updateOrCreate(
            ['parent_part_revision_id' => $part1Rev->id, 'child_part_id' => $childCasting->id],
            [
                'child_part_revision_id' => $childCastingRev->id,
                'quantity' => 1,
                'unit' => 'ea',
                'sourcing_type' => PartBomItem::SOURCING_PURCHASED,
                'is_ppap_required' => true,
                'sort_order' => 1,
                'notes' => 'Primary Tier-3 raw casting supplied by Precision Parts Inc.',
            ]
        );

        PartBomItem::updateOrCreate(
            ['parent_part_revision_id' => $part1Rev->id, 'child_part_id' => $childBolt->id],
            [
                'quantity' => 2,
                'unit' => 'pcs',
                'sourcing_type' => PartBomItem::SOURCING_PURCHASED,
                'is_ppap_required' => false,
                'ppap_waiver_reason' => 'Standard commercial off-the-shelf fastener.',
                'sort_order' => 2,
            ]
        );

        // 5. Create Drawings & Revisions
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

        // 6. Create Key Characteristics (KCC/KPC)
        $charOD = Characteristic::updateOrCreate(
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

        $charThickness = Characteristic::updateOrCreate(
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

        $charRunout = Characteristic::updateOrCreate(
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

        // 7. Create Quality Artifacts before ECR impacts so real IDs are referenced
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

        $processFlow1 = ProcessFlow::updateOrCreate(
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

        $pfmea1 = Pfmea::updateOrCreate(
            ['part_id' => $part1->id, 'title' => 'Brake Rotor Machining PFMEA'],
            [
                'dfmea_id' => $dfmea1->id,
                'description' => 'Process Failure Mode and Effects Analysis for brake rotor machining operations.',
                'status' => 'review_required',
                'needs_review' => true,
                'review_reason' => 'Disc Thickness tolerance review triggered by ECR-2026-0001.',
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

        $controlPlan = ControlPlan::updateOrCreate(
            ['part_id' => $part1->id, 'title' => 'Brake Rotor Production Control Plan'],
            [
                'pfmea_id' => $pfmea1->id,
                'process_flow_id' => $processFlow1->id,
                'description' => 'Production control plan for the front brake rotor assembly.',
                'revision' => 'B',
                'type' => 'production',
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
                'status' => 'review_required',
                'needs_review' => true,
                'review_reason' => 'Disc Thickness tolerance review triggered by ECR-2026-0001.',
                'approval_state' => 'approved',
                'owner_id' => $qualityEng->id,
            ]
        );

        $workInstruction1 = WorkInstruction::updateOrCreate(
            ['part_id' => $part1->id, 'title' => 'Finish Turning Operation - Op 30'],
            [
                'control_plan_id' => $controlPlan->id,
                'description' => 'Work instruction for the finish turning operation on the brake rotor.',
                'revision' => 'B',
                'content' => "1. Mount rotor on fixture using hub bore and bolt circle.\n2. Verify fixture runout < 0.005 mm.\n3. Set tool offset per setup sheet.\n4. Run finish pass at 800 RPM, 0.15 mm/rev feed.\n5. Measure disc thickness at 4 points (90° apart).\n6. Record measurements on SPC chart.\n7. If out of tolerance, adjust offset and re-cut.",
                'status' => 'review_required',
                'approval_state' => 'approved',
                'locked' => true,
                'locked_reason' => 'Upstream engineering change request pending (ECR-2026-0001)',
                'owner_id' => $qualityEng->id,
            ]
        );

        // 8. Golden Thread Characteristic Links + Dependency Graph Sync
        CharacteristicLink::updateOrCreate(
            ['characteristic_id' => $charThickness->id, 'linkable_type' => 'ProcessFlow', 'linkable_id' => $processFlow1->id],
            ['role' => 'monitored', 'notes' => 'Checked at Op 30 Finish Turning']
        );
        CharacteristicLink::updateOrCreate(
            ['characteristic_id' => $charThickness->id, 'linkable_type' => 'Pfmea', 'linkable_id' => $pfmea1->id],
            ['role' => 'controlled', 'risk_rating' => 84, 'notes' => 'Tool wear failure mode RPN 84']
        );
        CharacteristicLink::updateOrCreate(
            ['characteristic_id' => $charThickness->id, 'linkable_type' => 'ControlPlan', 'linkable_id' => $controlPlan->id],
            ['role' => 'controlled', 'notes' => 'Xbar-R Chart every 10th part']
        );
        CharacteristicLink::updateOrCreate(
            ['characteristic_id' => $charThickness->id, 'linkable_type' => 'WorkInstruction', 'linkable_id' => $workInstruction1->id],
            ['role' => 'verified', 'notes' => '4-point micrometer check']
        );
        CharacteristicLink::updateOrCreate(
            ['characteristic_id' => $charRunout->id, 'linkable_type' => 'ControlPlan', 'linkable_id' => $controlPlan->id],
            ['role' => 'verified', 'notes' => '100% dial indicator check']
        );
        CharacteristicLink::updateOrCreate(
            ['characteristic_id' => $charOD->id, 'linkable_type' => 'Pfmea', 'linkable_id' => $pfmea1->id],
            ['role' => 'monitored', 'risk_rating' => 60]
        );

        app(DependencyGraphService::class)->syncPartChain($part1);

        // 9. Create Engineering Change Requests (ECRs) with 4M fields & real impact IDs
        $ecr1 = ChangeRequest::updateOrCreate(
            ['cr_number' => 'ECR-2026-0001'],
            [
                'title' => 'Modify Rotor Vane Cooling Passages & Thickness Tolerance',
                'affected_entity_type' => 'App\Models\Part',
                'affected_entity_id' => $part1->id,
                'customer_id' => $customer1->id,
                'category_4m' => 'material',
                'change_nature' => 'permanent',
                'before_condition' => 'Cooling vane wall thickness 3.0 mm nominal',
                'after_condition' => 'Cooling vane wall thickness 3.5 mm nominal',
                'description' => 'Engineering change to update cooling vane wall thickness from 3.0mm to 3.5mm to eliminate micro-fractures during severe thermal cycling tests.',
                'priority' => 'high',
                'customer_notified' => true,
                'customer_approval_required' => true,
                'customer_approved' => false,
                'status' => 'pending',
                'initiator_id' => $engineer->id,
            ]
        );

        $ecr2 = ChangeRequest::updateOrCreate(
            ['cr_number' => 'ECR-2026-0002'],
            [
                'title' => 'Control Arm Bushing Mount Chamfer Update',
                'affected_entity_type' => 'App\Models\Part',
                'affected_entity_id' => $part2->id,
                'customer_id' => $customer2->id,
                'category_4m' => 'method',
                'change_nature' => 'permanent',
                'before_condition' => 'Sharp edge at bushing press bore',
                'after_condition' => '1.5 mm x 45° chamfer on bushing press bore',
                'description' => 'Add 1.5mm x 45° chamfer on bushing press bore to ease assembly.',
                'priority' => 'medium',
                'customer_notified' => true,
                'customer_approval_required' => false,
                'customer_approved' => true,
                'status' => 'resolved',
                'resolution' => 'Approved by Quality and Production. Chamfer updated in Rev A.2 blueprint.',
                'resolved_at' => now()->subDays(2),
                'initiator_id' => $engineer->id,
            ]
        );

        ChangeRequestImpact::updateOrCreate(
            ['change_request_id' => $ecr1->id, 'entity_type' => 'Drawing', 'entity_id' => $drawing1->id],
            [
                'impact_description' => 'Drawing DWG-BRK-001-A requires Rev C.1 blueprint update for vane wall geometry.',
                'status' => 'pending',
            ]
        );

        ChangeRequestImpact::updateOrCreate(
            ['change_request_id' => $ecr1->id, 'entity_type' => 'DFMEA', 'entity_id' => $dfmea1->id],
            [
                'impact_description' => 'DFMEA RPN recalculation required for thermal stress failure mode.',
                'status' => 'pending',
            ]
        );

        ChangeRequestImpact::updateOrCreate(
            ['change_request_id' => $ecr1->id, 'entity_type' => 'WorkInstruction', 'entity_id' => $workInstruction1->id],
            [
                'impact_description' => 'Work Instruction Op 30 auto-locked on shopfloor pending blueprint release.',
                'status' => 'pending',
            ]
        );

        ChangeRequestImpact::updateOrCreate(
            ['change_request_id' => $ecr2->id, 'entity_type' => 'Drawing', 'entity_id' => $drawing2->id],
            [
                'impact_description' => 'Drawing DWG-SUS-002-A updated to Rev A.2.',
                'status' => 'resolved',
                'resolved_at' => now()->subDays(2),
            ]
        );

        // 10. Pending Approvals Queue
        $ecr1->approvals()->updateOrCreate(
            ['title' => 'ECR Approval: Modify Rotor Vane Cooling Passages'],
            [
                'requested_by' => $engineer->id,
                'assigned_to' => $qualityEng->id,
                'status' => 'pending',
            ]
        );

        $part4->approvals()->updateOrCreate(
            ['title' => 'Initial Release Approval: ENG-TUR-004'],
            [
                'requested_by' => $engineer->id,
                'assigned_to' => $qualityEng->id,
                'status' => 'pending',
            ]
        );

        $drawing3->approvals()->updateOrCreate(
            ['title' => 'Initial Release Approval: DWG-TUR-004-A'],
            [
                'requested_by' => $engineer->id,
                'assigned_to' => $qualityEng->id,
                'status' => 'pending',
            ]
        );

        // 11. Parent & Tier-3 Child PPAP Packages using Customer CSR element matrix
        $ppap = PpapPackage::updateOrCreate(
            ['part_id' => $part1->id],
            [
                'part_revision_id' => $part1Rev->id,
                'supplier_id' => $supplier1->id,
                'level' => $customer1->getDefaultSubmissionLevel(),
                'submission_level' => 'level_'.$customer1->getDefaultSubmissionLevel(),
                'submission_reason' => 'Engineering change / thermal vane update',
                'status' => 'review_required',
                'needs_review' => true,
                'review_reason' => 'Disc Thickness tolerance review triggered by ECR-2026-0001.',
                'submission_date' => now()->subWeeks(2),
                'due_date' => now()->addWeeks(2),
                'owner_id' => $qualityEng->id,
            ]
        );
        $ppap->initializeOrSyncElements($customer1);

        // Mark sample element statuses using canonical element_1..element_18 keys
        $sampleStatuses = [
            'element_1' => 'approved',
            'element_2' => 'under_review',
            'element_4' => 'under_review',
            'element_5' => 'approved',
            'element_6' => 'under_review',
            'element_7' => 'under_review',
            'element_8' => 'under_review',
            'element_12' => 'approved',
            'element_16' => 'approved',
            'element_17' => 'approved',
        ];
        foreach ($sampleStatuses as $key => $status) {
            $ppap->elements()->where('element_type', $key)->update([
                'approval_status' => $status,
                'reviewer_id' => $qualityEng->id,
            ]);
        }

        // Approved Tier-3 child casting PPAP so Part 1 BOM readiness reads 100%
        $childPpap = PpapPackage::updateOrCreate(
            ['part_id' => $childCasting->id],
            [
                'part_revision_id' => $childCastingRev->id,
                'supplier_id' => $supplier1->id,
                'level' => 3,
                'submission_level' => 'level_3',
                'submission_reason' => 'Initial Tier-3 supplier submission',
                'status' => 'approved',
                'submission_date' => now()->subMonths(2),
                'owner_id' => $qualityEng->id,
            ]
        );
        $childPpap->initializeOrSyncElements();
        $childPpap->elements()->update([
            'approval_status' => 'approved',
            'reviewer_id' => $qualityEng->id,
        ]);

        // 12. Supplier Submissions (tied to supplier1 matching supplier@eqms.local)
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
