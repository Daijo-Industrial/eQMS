<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Part;
use App\Models\Drawing;
use App\Models\Role;

class StrictEcrEnforcementTest extends TestCase
{
    public function test_draft_part_can_be_edited_directly()
    {
        $user = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $user->roles()->attach($adminRole);

        $part = Part::create([
            'part_number' => 'PRT-DRAFT-' . time(),
            'name' => 'Draft Bracket',
            'status' => 'draft',
            'owner_id' => $user->id
        ]);

        $response = $this->actingAs($user)->put(route('parts.update', $part), [
            'part_number' => $part->part_number,
            'name' => 'Updated Draft Bracket Name',
            'status' => 'draft'
        ]);

        $response->assertRedirect(route('parts.show', $part));
        $this->assertDatabaseHas('parts', [
            'id' => $part->id,
            'name' => 'Updated Draft Bracket Name'
        ]);
    }

    public function test_released_part_cannot_be_edited_directly()
    {
        $user = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $user->roles()->attach($adminRole);

        $part = Part::create([
            'part_number' => 'PRT-REL-' . time(),
            'name' => 'Released Turbocharger',
            'status' => 'active',
            'owner_id' => $user->id
        ]);

        $response = $this->actingAs($user)->put(route('parts.update', $part), [
            'part_number' => $part->part_number,
            'name' => 'Unauthorized Direct Update Attempt',
            'status' => 'active'
        ]);

        $response->assertRedirect(route('parts.show', $part));
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('parts', [
            'id' => $part->id,
            'name' => 'Released Turbocharger'
        ]);
    }

    public function test_released_drawing_cannot_be_edited_directly()
    {
        $user = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $user->roles()->attach($adminRole);

        $part = Part::create([
            'part_number' => 'PRT-DWG-' . time(),
            'name' => 'Part with Drawing',
            'status' => 'active',
            'owner_id' => $user->id
        ]);

        $drawing = Drawing::create([
            'drawing_number' => 'DRW-REL-001',
            'title' => 'Released Blueprint',
            'part_id' => $part->id,
            'status' => 'active',
            'owner_id' => $user->id
        ]);

        $response = $this->actingAs($user)->put(route('drawings.update', $drawing), [
            'title' => 'Attempted Direct Edit'
        ]);

        $response->assertRedirect(route('drawings.show', $drawing));
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('drawings', [
            'id' => $drawing->id,
            'title' => 'Released Blueprint'
        ]);
    }
}
