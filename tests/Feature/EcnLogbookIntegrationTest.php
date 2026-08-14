<?php

namespace Tests\Feature;

use App\Models\ChangeRequest;
use App\Models\Customer;
use App\Models\Part;
use App\Models\User;
use App\Services\EcnImportService;
use Tests\TestCase;

class EcnLogbookIntegrationTest extends TestCase
{
    use \Illuminate\Foundation\Testing\RefreshDatabase;

    public function test_can_create_ecr_with_4m_before_after_delta_and_customer_eo()
    {
        $user = User::factory()->create();
        $adminRole = \App\Models\Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $user->roles()->attach($adminRole);

        $customer = Customer::create(['name' => 'IKUYO', 'code' => 'IKUYO_' . time(), 'status' => 'active']);
        $part = Part::create([
            'part_number' => 'PRT-WELD-99',
            'name' => 'Garnish Assy Flap',
            'customer_id' => $customer->id,
            'status' => 'active',
            'revision' => 'A.1',
            'owner_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->post(route('change-requests.store'), [
            'cr_number' => 'ECR-2026-MANUAL-01',
            'title' => 'Change Felt Shape & Reduce Weld Points',
            'entity_type' => 'App\Models\Part',
            'entity_id' => $part->id,
            // customer_id is omitted on purpose to test auto-inheritance from Part!
            'customer_eo_number' => 'EO AM031',
            'before_condition' => '- T10x124x188MM, 9 weld points',
            'after_condition' => '- T10x124x176MM, 7 weld points',
            'category_4m' => 'method',
            'change_nature' => 'permanent',
            'priority' => 'high',
            'customer_approval_required' => 1,
            'description' => 'Reduce weld cycle time while maintaining peel strength.',
            'training_date' => '2026-08-20',
            'effective_date' => '2026-08-25',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('change_requests', [
            'cr_number' => 'ECR-2026-MANUAL-01',
            'customer_id' => $customer->id, // auto-inherited!
            'category_4m' => 'method',
            'title' => 'Change Felt Shape & Reduce Weld Points',
            'customer_eo_number' => 'EO AM031',
            'before_condition' => '- T10x124x188MM, 9 weld points',
            'after_condition' => '- T10x124x176MM, 7 weld points',
            'change_nature' => 'permanent',
            'customer_approval_required' => 1,
        ]);
    }

    public function test_can_create_temporary_deviation_with_lot_cap()
    {
        $user = User::factory()->create();
        $adminRole = \App\Models\Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $user->roles()->attach($adminRole);

        $part = Part::create([
            'part_number' => 'PRT-TEMP-SPRAY',
            'name' => 'Temporary Spray Part',
            'status' => 'active',
            'revision' => 'A.1',
            'owner_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->post(route('change-requests.store'), [
            'title' => 'Temporary Spray Touch Up on Pin Mark',
            'entity_type' => 'App\Models\Part',
            'entity_id' => $part->id,
            'before_condition' => 'No spray',
            'after_condition' => 'Touch up spray applied',
            'change_nature' => 'temporary',
            'temp_lot_quantity' => 'FOR QTY 1300PCS',
            'priority' => 'medium',
            'description' => 'Temporary cosmetic rework until mold pin is polished.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('change_requests', [
            'title' => 'Temporary Spray Touch Up on Pin Mark',
            'change_nature' => 'temporary',
            'temp_lot_quantity' => 'FOR QTY 1300PCS',
        ]);
    }

    public function test_can_view_and_filter_ecn_logbook_matrix()
    {
        $user = User::factory()->create();
        $adminRole = \App\Models\Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $user->roles()->attach($adminRole);

        $customer = Customer::create(['name' => 'IKUYO Test OEM', 'code' => 'IKUYO_TEST_' . time(), 'status' => 'active']);
        $part = Part::create([
            'part_number' => 'PRT-RESIN-001',
            'name' => 'Resin Test Part',
            'status' => 'active',
            'revision' => 'A.1',
            'owner_id' => $user->id,
        ]);

        $cr = ChangeRequest::create([
            'title' => 'Switch Resin to PP-840JFS2',
            'affected_entity_type' => Part::class,
            'affected_entity_id' => $part->id,
            'customer_id' => $customer->id,
            'customer_eo_number' => 'EO AM999',
            'before_condition' => 'PP-ECOM',
            'after_condition' => 'PP-840JFS2',
            'change_nature' => 'permanent',
            'priority' => 'high',
            'status' => 'approved',
            'initiator_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->get(route('change-requests.logbook', [
            'customer_id' => $customer->id,
            'search' => 'PP-840JFS2',
        ]));

        $response->assertOk();
        $response->assertSee('ECN Logbook Matrix');
        $response->assertSee('Switch Resin to PP-840JFS2');
        $response->assertSee('EO AM999');
        $response->assertSee('PP-840JFS2');
    }

    public function test_ecn_importer_service_can_parse_and_import_excel_logbook()
    {
        $filePath = base_path('ECN logbook.xlsx');
        if (!file_exists($filePath)) {
            $this->markTestSkipped('ECN logbook.xlsx file not present.');
        }

        $user = User::factory()->create();
        $adminRole = \App\Models\Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $user->roles()->attach($adminRole);

        $importer = app(EcnImportService::class);

        $result = $importer->importFromFile($filePath, $user->id);

        $this->assertGreaterThan(0, $result['total']);
        $this->assertDatabaseHas('customers', ['code' => 'IKUYO']);
        $this->assertDatabaseHas('parts', ['customer_id' => Customer::where('code', 'IKUYO')->first()->id]);
    }

    public function test_can_export_ecn_logbook_to_csv()
    {
        $user = User::factory()->create();
        $adminRole = \App\Models\Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $user->roles()->attach($adminRole);

        $customer = Customer::create(['name' => 'IKUYO Export', 'code' => 'IKUYO_EXP_' . time(), 'status' => 'active']);
        $part = Part::create([
            'part_number' => 'PRT-EXP-001',
            'name' => 'Export Part',
            'status' => 'active',
            'revision' => 'A.1',
            'owner_id' => $user->id,
        ]);

        ChangeRequest::create([
            'title' => 'Export Verification ECR',
            'affected_entity_type' => Part::class,
            'affected_entity_id' => $part->id,
            'customer_id' => $customer->id,
            'customer_eo_number' => 'EO EXP101',
            'before_condition' => 'Old Spec',
            'after_condition' => 'New Spec',
            'change_nature' => 'permanent',
            'priority' => 'medium',
            'status' => 'approved',
            'initiator_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->get(route('change-requests.export-logbook', [
            'customer_id' => $customer->id,
        ]));

        $response->assertOk();
        $this->assertTrue(str_contains($response->headers->get('Content-Disposition'), 'attachment; filename="ECN_Logbook_'));
    }
}
