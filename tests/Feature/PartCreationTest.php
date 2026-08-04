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
            'description' => 'High precision CNC bracket',
            'status' => 'active',
            'revision' => 'A.1'
        ]);

        $response->assertRedirect(route('parts.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('parts', [
            'name' => 'Test Turbocharger Bracket',
            'status' => 'active',
            'revision' => 'A.1'
        ]);
    }
}
