<?php

namespace Tests\Feature;

use App\Models\Part;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Drawing;
use App\Models\Dfmea;
use App\Models\Pfmea;
use App\Models\ControlPlan;
use App\Models\WorkInstruction;
use App\Models\PpapPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartCreationAndApqpReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_engineer_can_create_draft_part()
    {
        $engineer = User::factory()->create(['name' => 'Jane Engineer']);
        $engRole = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineering', 'description' => 'Engineer']);
        $engineer->roles()->attach($engRole);

        $supplier = Supplier::create([
            'name' => 'Apex Machining',
            'code' => 'SUP-APEX-01',
            'status' => 'active',
        ]);

        $response = $this->actingAs($engineer)->post(route('parts.store'), [
            'part_number' => 'ENG-VALVE-100',
            'name' => 'Exhaust Valve Assembly',
            'description' => 'High-temperature sodium filled exhaust valve.',
            'revision' => 'A.1',
            'status' => 'draft',
            'supplier_id' => $supplier->id,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('parts', [
            'part_number' => 'ENG-VALVE-100',
            'status' => 'draft',
            'owner_id' => $engineer->id,
        ]);
    }

    public function test_part_approval_modal_renders_apqp_readiness_summary()
    {
        $engineer = User::factory()->create();
        $engRole = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineering', 'description' => 'Engineer']);
        $engineer->roles()->attach($engRole);

        $part = Part::create([
            'part_number' => 'ENG-VALVE-101',
            'name' => 'Intake Valve Assembly',
            'revision' => 'A.1',
            'status' => 'draft',
            'owner_id' => $engineer->id,
        ]);

        $response = $this->actingAs($engineer)->get(route('parts.show', $part));

        $response->assertStatus(200);
        $response->assertSee('ENG-VALVE-101');
        $response->assertSee('Submit for Approval');
        $response->assertSee('APQP Release Readiness');
        $response->assertSee('0 of 6 Gates');
    }

    public function test_part_request_approval_transitions_status_to_pending_approval()
    {
        $engineer = User::factory()->create();
        $engRole = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineering', 'description' => 'Engineer']);
        $engineer->roles()->attach($engRole);

        $qualityEng = User::factory()->create();
        $qualityRole = Role::firstOrCreate(['name' => 'quality_engineer'], ['display_name' => 'Quality Engineer', 'description' => 'QE']);
        $qualityEng->roles()->attach($qualityRole);

        $part = Part::create([
            'part_number' => 'ENG-VALVE-102',
            'name' => 'Fuel Injection Nozzle',
            'revision' => 'A.1',
            'status' => 'draft',
            'owner_id' => $engineer->id,
        ]);

        $response = $this->actingAs($engineer)
            ->from(route('parts.show', $part))
            ->post(route('parts.request-approval', $part), [
                'approver_id' => $qualityEng->id,
                'notes' => 'Submitting valve assembly for initial production readiness review.',
            ]);

        $response->assertRedirect(route('parts.show', $part));
        $this->assertDatabaseHas('parts', [
            'id' => $part->id,
            'status' => 'pending_approval',
        ]);
        $this->assertDatabaseHas('approvals', [
            'approvable_type' => 'App\Models\Part',
            'approvable_id' => $part->id,
            'assigned_to' => $qualityEng->id,
            'status' => 'pending',
        ]);
    }
}
