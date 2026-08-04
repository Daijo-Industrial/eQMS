<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Part;
use App\Models\Drawing;
use App\Models\Role;
use Illuminate\Http\Testing\File;
use Illuminate\Support\Facades\Storage;

class DrawingPreviewTest extends TestCase
{
    public function test_can_preview_and_download_drawing_revision_file()
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $user->roles()->attach($adminRole);

        $part = Part::create([
            'part_number' => 'PRT-PREV-' . time(),
            'name' => 'Preview Test Part',
            'status' => 'active',
            'owner_id' => $user->id
        ]);

        $file = File::create('blueprint.pdf', 100);

        $this->actingAs($user)->post(route('drawings.store'), [
            'part_id' => $part->id,
            'drawing_number' => 'DRW-PREV-001',
            'title' => 'Preview Blueprint',
            'initial_revision' => 'A.1',
            'file' => $file
        ]);

        $drawing = Drawing::where('drawing_number', 'DRW-PREV-001')->firstOrFail();
        $revision = $drawing->revisions()->firstOrFail();

        // 1. Test Preview Route
        $previewResponse = $this->actingAs($user)->get(route('drawings.revisions.preview', $revision));
        $previewResponse->assertStatus(200);

        // 2. Test Download Route
        $downloadResponse = $this->actingAs($user)->get(route('drawings.revisions.download', $revision));
        $downloadResponse->assertStatus(200);
    }
}
