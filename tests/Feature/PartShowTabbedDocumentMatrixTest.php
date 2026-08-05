<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Part;
use App\Models\Drawing;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;

class PartShowTabbedDocumentMatrixTest extends TestCase
{
    use RefreshDatabase;

    public function test_part_show_view_renders_tabbed_apqp_document_matrix()
    {
        $engineer = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineering']);
        $engineer->roles()->attach($role);

        $part = Part::create([
            'part_number' => 'PRT-TAB-001',
            'name' => 'Turbo Intake Pipe',
            'status' => 'active',
            'owner_id' => $engineer->id,
        ]);

        $drawing = Drawing::create([
            'drawing_number' => 'DRW-TAB-001',
            'title' => 'Turbo Intake Blueprint',
            'part_id' => $part->id,
            'status' => 'active',
            'owner_id' => $engineer->id,
        ]);

        $part->dfmeas()->create(['title' => 'Intake DFMEA', 'status' => 'active', 'owner_id' => $engineer->id]);
        $part->controlPlans()->create(['title' => 'Intake Control Plan', 'status' => 'active', 'owner_id' => $engineer->id]);
        $part->workInstructions()->create(['title' => 'Intake SOP', 'status' => 'active', 'owner_id' => $engineer->id]);

        $response = $this->actingAs($engineer)->get(route('parts.show', $part));
        $response->assertStatus(200);

        // Assert Alpine tab buttons render
        $response->assertSee("activeTab: 'all'", false);
        $response->assertSee('All Docs');
        $response->assertSee('Drawings');
        $response->assertSee('DFMEAs');
        $response->assertSee('Control Plans');
        $response->assertSee('Instructions');

        // Assert quality documents render in matrix table
        $response->assertSee('DRW-TAB-001');
        $response->assertSee('Intake DFMEA');
        $response->assertSee('Intake Control Plan');
        $response->assertSee('Intake SOP');
    }
}
