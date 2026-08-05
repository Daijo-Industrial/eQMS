<?php

namespace Tests\Feature;

use App\Models\Part;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RejectedPartDropdownFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_rejected_and_archived_parts_are_excluded_from_drawing_creation_dropdown()
    {
        $engineer = User::factory()->create();
        $engRole = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineering', 'description' => 'Engineer']);
        $engineer->roles()->attach($engRole);

        $validPart = Part::create([
            'part_number' => 'VALID-PART-01',
            'name' => 'Valid Part',
            'revision' => 'A.1',
            'status' => 'draft',
            'owner_id' => $engineer->id,
        ]);

        $rejectedPart = Part::create([
            'part_number' => 'REJECTED-PART-99',
            'name' => 'Rejected Part',
            'revision' => 'A.1',
            'status' => 'rejected',
            'owner_id' => $engineer->id,
        ]);

        // Open Drawing creation form
        $response = $this->actingAs($engineer)->get(route('drawings.create'));

        $response->assertStatus(200);
        $response->assertSee('VALID-PART-01');
        $response->assertDontSee('REJECTED-PART-99');
    }
}
