<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Part;
use App\Models\Drawing;
use App\Models\Role;
use Illuminate\Http\Testing\File;
use Illuminate\Support\Facades\Storage;

class DrawingRevisionUploadTest extends TestCase
{
    public function test_can_upload_drawing_revision()
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $user->roles()->attach($adminRole);

        $part = Part::create([
            'part_number' => 'PRT-REV-' . time(),
            'name' => 'Revision Upload Part',
            'status' => 'active',
            'owner_id' => $user->id
        ]);

        $drawing = Drawing::create([
            'drawing_number' => 'DRW-REV-001',
            'title' => 'Initial Drawing',
            'part_id' => $part->id,
            'status' => 'active',
            'owner_id' => $user->id
        ]);

        $file = File::create('revision_b1.pdf', 200);

        $response = $this->actingAs($user)->post(route('drawings.revisions.store', $drawing), [
            'revision' => 'B.1',
            'changes' => 'Updated mounting hole dimensions',
            'file' => $file
        ]);

        $response->assertRedirect(route('drawings.show', $drawing));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('drawing_revisions', [
            'drawing_id' => $drawing->id,
            'revision' => 'B.1',
            'notes' => 'Updated mounting hole dimensions'
        ]);
    }
}
