<?php

namespace Tests\Feature;

use App\Models\Drawing;
use App\Models\Part;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Stage2DrawingAndRevisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_engineer_can_create_drawing_with_initial_revision()
    {
        Storage::fake('local');

        $engineer = User::factory()->create();
        $engRole = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineering', 'description' => 'Engineer']);
        $engineer->roles()->attach($engRole);

        $part = Part::create([
            'part_number' => 'DWG-PART-001',
            'name' => 'Machined Rotor',
            'revision' => 'A.1',
            'status' => 'active',
            'owner_id' => $engineer->id,
        ]);

        $file = UploadedFile::fake()->create('blueprint_rev_a.pdf', 500, 'application/pdf');

        $response = $this->actingAs($engineer)->post(route('drawings.store'), [
            'part_id' => $part->id,
            'drawing_number' => 'DRW-ROTOR-01',
            'title' => 'Rotor Machining Specification',
            'initial_revision' => 'A.1',
            'file' => $file,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('drawings', [
            'drawing_number' => 'DRW-ROTOR-01',
            'part_id' => $part->id,
            'status' => 'draft',
        ]);
        $this->assertDatabaseHas('drawing_revisions', [
            'revision' => 'A.1',
            'notes' => 'Initial release',
        ]);
    }

    public function test_adding_new_drawing_revision_triggers_review_required()
    {
        Storage::fake('local');

        $engineer = User::factory()->create();
        $engRole = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineering', 'description' => 'Engineer']);
        $engineer->roles()->attach($engRole);

        $part = Part::create([
            'part_number' => 'DWG-PART-002',
            'name' => 'Cylinder Head',
            'revision' => 'A.1',
            'status' => 'active',
            'owner_id' => $engineer->id,
        ]);

        $drawing = Drawing::create([
            'part_id' => $part->id,
            'drawing_number' => 'DRW-CYL-02',
            'title' => 'Cylinder Head Blueprint',
            'status' => 'active',
            'owner_id' => $engineer->id,
        ]);

        $file = UploadedFile::fake()->create('blueprint_rev_b.pdf', 600, 'application/pdf');

        $response = $this->actingAs($engineer)->post(route('drawings.revisions.store', $drawing), [
            'revision' => 'B.1',
            'changes' => 'Updated oil gallery diameter to 12.5mm per ECR-2026-004.',
            'file' => $file,
        ]);

        $response->assertRedirect(route('drawings.show', $drawing));
        $this->assertDatabaseHas('drawings', [
            'id' => $drawing->id,
            'status' => 'review_required',
        ]);
        $this->assertDatabaseHas('drawing_revisions', [
            'drawing_id' => $drawing->id,
            'revision' => 'B.1',
            'notes' => 'Updated oil gallery diameter to 12.5mm per ECR-2026-004.',
        ]);
    }

    public function test_released_drawing_cannot_be_edited_directly_without_ecr()
    {
        $engineer = User::factory()->create();
        $engRole = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineering', 'description' => 'Engineer']);
        $engineer->roles()->attach($engRole);

        $part = Part::create([
            'part_number' => 'DWG-PART-003',
            'name' => 'Block',
            'revision' => 'A.1',
            'status' => 'active',
            'owner_id' => $engineer->id,
        ]);

        $drawing = Drawing::create([
            'part_id' => $part->id,
            'drawing_number' => 'DRW-LOCKED-01',
            'title' => 'Released Blueprint',
            'status' => 'active',
            'owner_id' => $engineer->id,
        ]);

        $response = $this->actingAs($engineer)->get(route('drawings.edit', $drawing));
        $response->assertRedirect(route('drawings.show', $drawing));
        $response->assertSessionHas('error');
    }
}
