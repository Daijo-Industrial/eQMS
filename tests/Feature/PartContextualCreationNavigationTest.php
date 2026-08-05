<?php

namespace Tests\Feature;

use App\Models\Part;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartContextualCreationNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_part_id_query_parameter_preselects_part_in_creation_forms()
    {
        $engineer = User::factory()->create();
        $engRole = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineering', 'description' => 'Engineer']);
        $engineer->roles()->attach($engRole);

        $part = Part::create([
            'part_number' => 'PRESELECT-01',
            'name' => 'Crankshaft Housing',
            'revision' => 'A.1',
            'status' => 'draft',
            'owner_id' => $engineer->id,
        ]);

        // 1. Drawing creation form with part_id pre-fill
        $response = $this->actingAs($engineer)->get(route('drawings.create', ['part_id' => $part->id]));
        $response->assertStatus(200);
        $response->assertSee('selected');

        // 2. DFMEA creation form with part_id pre-fill
        $response = $this->actingAs($engineer)->get(route('dfmea.create', ['part_id' => $part->id]));
        $response->assertStatus(200);
        $response->assertSee('PRESELECT-01');

        // 3. PFMEA creation form with part_id pre-fill
        $response = $this->actingAs($engineer)->get(route('pfmea.create', ['part_id' => $part->id]));
        $response->assertStatus(200);
        $response->assertSee('PRESELECT-01');
    }
}
