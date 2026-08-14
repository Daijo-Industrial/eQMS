<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Part;

class PartCreationTest extends TestCase
{
    public function test_can_create_part_via_form_post()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('parts.store'), [
            'part_number' => 'PRT-TEST-' . time(),
            'name' => 'Test Turbocharger Bracket',
            'model' => 'Model Y Platform',
            'description' => 'High precision CNC bracket',
            'status' => 'active',
            'revision' => 'A.1'
        ]);

        $response->assertRedirect(route('parts.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('parts', [
            'name' => 'Test Turbocharger Bracket',
            'model' => 'Model Y Platform',
            'status' => 'active',
            'revision' => 'A.1'
        ]);
    }

    public function test_can_create_part_with_null_model()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('parts.store'), [
            'part_number' => 'PRT-NULL-MODEL-' . time(),
            'name' => 'Test Null Model Bracket',
            'model' => null,
            'status' => 'draft',
            'revision' => 'A.1'
        ]);

        $response->assertRedirect(route('parts.index'));

        $this->assertDatabaseHas('parts', [
            'name' => 'Test Null Model Bracket',
            'model' => null,
            'status' => 'draft',
        ]);
    }

    public function test_can_update_and_search_part_by_model()
    {
        $user = User::factory()->create();

        $part = Part::create([
            'part_number' => 'PRT-SRCH-MODEL',
            'name' => 'Searchable Part',
            'model' => 'Falcon Heavy Wing',
            'status' => 'draft',
            'revision' => 'A.1',
            'owner_id' => $user->id,
        ]);

        // Test update
        $updateResp = $this->actingAs($user)->put(route('parts.update', $part), [
            'model' => 'Starship Flap V2',
        ]);
        $updateResp->assertRedirect(route('parts.show', $part));

        $part->refresh();
        $this->assertEquals('Starship Flap V2', $part->model);

        // Test search by model
        $searchResp = $this->actingAs($user)->get(route('parts.index', ['search' => 'Starship Flap']));
        $searchResp->assertOk();
        $searchResp->assertSee('Starship Flap V2');
        $searchResp->assertSee('PRT-SRCH-MODEL');
    }
}
