<?php

namespace Tests\Feature;

use App\Models\Characteristic;
use App\Models\Drawing;
use App\Models\Part;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Stage2CharacteristicsManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_engineer_can_add_edit_and_delete_drawing_characteristics()
    {
        $engineer = User::factory()->create();
        $engRole = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineering', 'description' => 'Engineer']);
        $engineer->roles()->attach($engRole);

        $part = Part::create([
            'part_number' => 'CHAR-PART-001',
            'name' => 'Steering Shaft',
            'revision' => 'A.1',
            'status' => 'draft',
            'owner_id' => $engineer->id,
        ]);

        $drawing = Drawing::create([
            'part_id' => $part->id,
            'drawing_number' => 'DRW-SHAFT-01',
            'title' => 'Steering Shaft Blueprint',
            'status' => 'draft',
            'owner_id' => $engineer->id,
        ]);

        $drawing->revisions()->create([
            'revision' => 'A.1',
            'file_path' => 'drawings/shaft.pdf',
            'notes' => 'Initial upload',
            'uploaded_by' => $engineer->id,
        ]);

        // 1. Store Characteristic
        $response = $this->actingAs($engineer)->post(route('drawings.characteristics.store', $drawing), [
            'name' => 'Outer Diameter Feature #3',
            'type' => 'key',
            'specification' => '25.00 mm',
            'tolerance' => '± 0.02 mm',
            'measurement_method' => 'CMM Inspection',
            'notes' => 'Critical fit parameter for bearing housing',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('characteristics', [
            'part_id' => $part->id,
            'name' => 'Outer Diameter Feature #3',
            'type' => 'key',
            'specification' => '25.00 mm',
        ]);

        $characteristic = Characteristic::where('name', 'Outer Diameter Feature #3')->first();

        // 2. Update Characteristic
        $response = $this->actingAs($engineer)->put(route('drawings.characteristics.update', [$drawing, $characteristic]), [
            'name' => 'Outer Diameter Feature #3 (Tight Fit)',
            'type' => 'key',
            'specification' => '25.05 mm',
            'tolerance' => '± 0.01 mm',
            'measurement_method' => 'Optical Micrometer',
            'notes' => 'Updated per engineering review',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('characteristics', [
            'id' => $characteristic->id,
            'name' => 'Outer Diameter Feature #3 (Tight Fit)',
            'specification' => '25.05 mm',
        ]);

        // 3. Verify characteristic appears on Part detail page
        $response = $this->actingAs($engineer)->get(route('parts.show', $part));
        $response->assertStatus(200);
        $response->assertSee('Outer Diameter Feature #3 (Tight Fit)');
        $response->assertSee('25.05 mm');

        // 4. Delete Characteristic
        $response = $this->actingAs($engineer)->delete(route('drawings.characteristics.destroy', [$drawing, $characteristic]));
        $response->assertRedirect();
        $this->assertSoftDeleted('characteristics', ['id' => $characteristic->id]);
    }

    public function test_modifying_characteristics_is_blocked_when_drawing_is_rejected_or_pending()
    {
        $engineer = User::factory()->create();
        $engRole = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineering', 'description' => 'Engineer']);
        $engineer->roles()->attach($engRole);

        $part = Part::create([
            'part_number' => 'CHAR-LOCKED-01',
            'name' => 'Locked Bracket',
            'revision' => 'A.1',
            'status' => 'draft',
            'owner_id' => $engineer->id,
        ]);

        $drawing = Drawing::create([
            'part_id' => $part->id,
            'drawing_number' => 'DRW-LOCK-01',
            'title' => 'Locked Blueprint',
            'status' => 'rejected',
            'owner_id' => $engineer->id,
        ]);

        // Attempt to store characteristic on rejected drawing
        $response = $this->actingAs($engineer)->post(route('drawings.characteristics.store', $drawing), [
            'name' => 'Attempted KPC',
            'type' => 'key',
            'specification' => '10mm',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('characteristics', ['name' => 'Attempted KPC']);
    }
}
