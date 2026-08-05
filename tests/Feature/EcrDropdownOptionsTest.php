<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Part;
use App\Models\Drawing;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;

class EcrDropdownOptionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_active_or_released_parts_and_drawings_render_in_ecr_create_view()
    {
        $user = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $user->roles()->attach($adminRole);

        $part1 = Part::create(['part_number' => 'PRT-ALL-001', 'name' => 'Part One', 'status' => 'active', 'owner_id' => $user->id]);
        $part2 = Part::create(['part_number' => 'PRT-ALL-002', 'name' => 'Part Two', 'status' => 'draft', 'owner_id' => $user->id]);

        $drawing1 = Drawing::create(['drawing_number' => 'DRW-ALL-001', 'title' => 'Drawing One', 'part_id' => $part1->id, 'status' => 'active', 'owner_id' => $user->id]);
        $drawing2 = Drawing::create(['drawing_number' => 'DRW-ALL-002', 'title' => 'Drawing Two', 'part_id' => $part2->id, 'status' => 'active', 'owner_id' => $user->id]);

        $response = $this->actingAs($user)->get(route('change-requests.create'));
        $response->assertStatus(200);

        $response->assertSee('PRT-ALL-001');
        $response->assertDontSee('PRT-ALL-002');
        $response->assertSee('DRW-ALL-001');
        $response->assertSee('DRW-ALL-002');
    }
}
