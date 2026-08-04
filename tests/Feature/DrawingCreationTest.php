<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Part;
use Illuminate\Http\Testing\File;
use Illuminate\Support\Facades\Storage;

class DrawingCreationTest extends TestCase
{
    public function test_can_create_drawing_with_file_upload()
    {
        Storage::fake('drawings');

        $user = User::factory()->create();
        $adminRole = \App\Models\Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $user->roles()->attach($adminRole);
        $part = Part::create([
            'part_number' => 'PRT-DRW-' . time(),
            'name' => 'Test Casting Part',
            'status' => 'active',
            'revision' => 'A.1',
            'owner_id' => $user->id
        ]);

        $file = File::create('drawing_spec.pdf', 100);

        $response = $this->actingAs($user)->post(route('drawings.store'), [
            'part_id' => $part->id,
            'drawing_number' => 'DRW-TEST-001',
            'title' => 'Casting Specification Blueprint',
            'initial_revision' => 'A.1',
            'file' => $file
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('drawings', [
            'drawing_number' => 'DRW-TEST-001',
            'title' => 'Casting Specification Blueprint',
            'part_id' => $part->id
        ]);
    }
}
