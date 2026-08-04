<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Part;
use App\Models\ChangeRequest;
use App\Models\Role;

class EcrImpactAndTargetEntityTest extends TestCase
{
    use \Illuminate\Foundation\Testing\RefreshDatabase;

    public function test_can_create_ecr_with_target_entity_and_view_details()
    {
        $user = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $user->roles()->attach($adminRole);

        $part = Part::create([
            'part_number' => 'PRT-ECR-' . time(),
            'name' => 'ECR Targeted Part',
            'status' => 'active',
            'owner_id' => $user->id
        ]);

        $response = $this->actingAs($user)->post(route('change-requests.store'), [
            'title' => 'ECR Test for Target Part',
            'description' => 'Updating hole diameter from 5mm to 6mm',
            'priority' => 'high',
            'entity_type' => 'App\Models\Part',
            'entity_id' => $part->id
        ]);

        $response->assertRedirect();
        
        $cr = ChangeRequest::where('title', 'ECR Test for Target Part')->firstOrFail();
        $this->assertEquals('App\Models\Part', $cr->affected_entity_type);
        $this->assertEquals($part->id, $cr->affected_entity_id);

        // 1. Check index page renders target entity link
        $indexResponse = $this->actingAs($user)->get(route('change-requests.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee($part->part_number);

        // 2. Check show page renders target entity and impact section cleanly
        $showResponse = $this->actingAs($user)->get(route('change-requests.show', $cr));
        $showResponse->assertStatus(200);
        $showResponse->assertSee($part->part_number);
    }
}
