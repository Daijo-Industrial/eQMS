<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Part;
use App\Models\Drawing;
use App\Models\Role;

class DrawingIndexTest extends TestCase
{
    public function test_can_view_all_drawings_on_index_page()
    {
        $user = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $user->roles()->attach($adminRole);

        $part = Part::create([
            'part_number' => 'PRT-IDX-' . time(),
            'name' => 'Index Test Part',
            'status' => 'active',
            'owner_id' => $user->id
        ]);

        $drawing1 = Drawing::create([
            'drawing_number' => 'DRW-IDX-001',
            'title' => 'First Blueprint',
            'part_id' => $part->id,
            'status' => 'active',
            'owner_id' => $user->id
        ]);

        $drawing2 = Drawing::create([
            'drawing_number' => 'DRW-IDX-002',
            'title' => 'Second Blueprint',
            'part_id' => $part->id,
            'status' => 'active',
            'owner_id' => $user->id
        ]);

        $response = $this->actingAs($user)->get(route('drawings.index'));

        $response->assertStatus(200);
        $response->assertSee('DRW-IDX-001');
        $response->assertSee('DRW-IDX-002');
        $response->assertSee('First Blueprint');
        $response->assertSee('Second Blueprint');
    }
}
