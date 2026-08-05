<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Part;
use App\Models\Drawing;
use App\Models\Role;
use App\Models\ChangeRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ChangeRequestImpactLedgerTest extends TestCase
{
    use RefreshDatabase;

    public function test_ecr_creation_auto_populates_change_request_impacts_table()
    {
        $engineer = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineering']);
        $engineer->roles()->attach($role);

        $part = Part::create([
            'part_number' => 'PRT-ECR-IMP',
            'name' => 'Steering Gear Box',
            'status' => 'active',
            'owner_id' => $engineer->id,
        ]);

        $drawing = Drawing::create([
            'drawing_number' => 'DRW-ECR-IMP',
            'title' => 'Steering Gear Blueprint',
            'part_id' => $part->id,
            'status' => 'active',
            'owner_id' => $engineer->id,
        ]);

        $part->dfmeas()->create(['title' => 'Steering DFMEA', 'status' => 'active', 'owner_id' => $engineer->id]);
        $part->pfmeas()->create(['title' => 'Steering PFMEA', 'status' => 'active', 'owner_id' => $engineer->id]);
        $part->controlPlans()->create(['title' => 'Steering Control Plan', 'status' => 'active', 'owner_id' => $engineer->id]);
        $part->workInstructions()->create(['title' => 'Steering SOP', 'status' => 'active', 'owner_id' => $engineer->id]);

        // 1. Create ECR for active Part
        $response = $this->actingAs($engineer)->post(route('change-requests.store'), [
            'entity_type' => 'App\Models\Part',
            'entity_id' => $part->id,
            'title' => 'Modify Gear Ratio Tolerance',
            'priority' => 'high',
            'description' => 'ECR to update gear teeth pitch and mounting tolerance',
        ]);

        $response->assertRedirect();
        $cr = ChangeRequest::where('title', 'Modify Gear Ratio Tolerance')->firstOrFail();

        // 2. Assert change_request_impacts rows were auto-populated
        $this->assertDatabaseHas('change_request_impacts', [
            'change_request_id' => $cr->id,
            'entity_type' => 'Drawing',
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('change_request_impacts', [
            'change_request_id' => $cr->id,
            'entity_type' => 'DFMEA',
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('change_request_impacts', [
            'change_request_id' => $cr->id,
            'entity_type' => 'WorkInstruction',
            'status' => 'pending',
        ]);

        // 3. View ECR details and assert impact ledger table renders
        $view = $this->actingAs($engineer)->get(route('change-requests.show', $cr));
        $view->assertStatus(200);
        $view->assertSee('Downstream Impact Analysis &amp; Ledger', false);
        $view->assertSee('WorkInstruction');
        $view->assertSee('DFMEA');
    }
}
