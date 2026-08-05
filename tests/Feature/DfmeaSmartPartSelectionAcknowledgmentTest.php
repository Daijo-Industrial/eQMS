<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Part;
use App\Models\Dfmea;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;

class DfmeaSmartPartSelectionAcknowledgmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_dfmea_create_page_renders_parts_metadata_and_acknowledgment_banners()
    {
        $user = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'quality_engineer'], ['display_name' => 'Quality Engineer']);
        $user->roles()->attach($role);

        $activePart = Part::create(['part_number' => 'PRT-ACK-001', 'name' => 'Active Part with DFMEA', 'status' => 'active', 'owner_id' => $user->id]);
        $dfmea = Dfmea::create(['part_id' => $activePart->id, 'title' => 'Existing DFMEA', 'status' => 'active', 'owner_id' => $user->id]);
        $dfmea->revisions()->create(['revision' => 'A.1', 'content' => [], 'status' => 'active', 'approval_state' => 'approved']);

        $draftPart = Part::create(['part_number' => 'PRT-NPD-002', 'name' => 'Draft Part NPD', 'status' => 'draft', 'owner_id' => $user->id]);

        $response = $this->actingAs($user)->get(route('dfmea.create'));
        $response->assertStatus(200);

        // Verify Alpine partsMap payload contains metadata for existing DFMEA
        $response->assertSee('PRT-ACK-001');
        $response->assertSee('has_active_dfmea');
        $response->assertSee('Existing Active DFMEA Detected');
        $response->assertSee('New Product Development (NPD) Authoring');
    }
}
