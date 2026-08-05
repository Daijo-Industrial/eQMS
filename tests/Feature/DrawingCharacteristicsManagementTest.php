<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Part;
use App\Models\Drawing;
use App\Models\Role;
use App\Models\Characteristic;
use Illuminate\Foundation\Testing\RefreshDatabase;

class DrawingCharacteristicsManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_engineer_can_add_characteristic_to_drawing_and_view_it_on_part()
    {
        $engineer = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineering']);
        $engineer->roles()->attach($role);

        $part = Part::create([
            'part_number' => 'PRT-CHAR-001',
            'name' => 'Brake Caliper Bracket',
            'status' => 'draft',
            'owner_id' => $engineer->id,
        ]);

        $drawing = Drawing::create([
            'drawing_number' => 'DRW-CHAR-001',
            'title' => 'Caliper Blueprint',
            'part_id' => $part->id,
            'owner_id' => $engineer->id,
            'status' => 'draft',
        ]);

        $revision = $drawing->revisions()->create([
            'revision' => 'A.1',
            'file_path' => 'drawings/blueprint.pdf',
            'file_name' => 'blueprint.pdf',
            'uploaded_by' => $engineer->id,
        ]);

        // 1. Add Characteristic via Controller
        $response = $this->actingAs($engineer)->post(route('drawings.characteristics.store', $drawing), [
            'name' => 'Bore Diameter',
            'type' => 'key',
            'specification' => '45.0 mm',
            'tolerance' => '± 0.02 mm',
            'measurement_method' => 'CMM Gauge',
            'notes' => 'Critical safety dimension',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('characteristics', [
            'name' => 'Bore Diameter',
            'type' => 'key',
            'part_id' => $part->id,
            'drawing_revision_id' => $revision->id,
        ]);

        // 2. View Drawing Details and assert characteristic renders with Key / Critical badge
        $drawingView = $this->actingAs($engineer)->get(route('drawings.show', $drawing));
        $drawingView->assertStatus(200);
        $drawingView->assertSee('Bore Diameter');
        $drawingView->assertSee('Key / Critical (KPC)');
        $drawingView->assertSee('45.0 mm');

        // 3. View Part Details and assert characteristic appears in part summary
        $partView = $this->actingAs($engineer)->get(route('parts.show', $part));
        $partView->assertStatus(200);
        $partView->assertSee('Bore Diameter');
        $partView->assertSee('CMM Gauge');

        // 4. Delete Characteristic
        $char = Characteristic::where('name', 'Bore Diameter')->firstOrFail();
        $deleteResponse = $this->actingAs($engineer)->delete(route('drawings.characteristics.destroy', [$drawing, $char]));
        $deleteResponse->assertRedirect();

        $this->assertSoftDeleted('characteristics', ['id' => $char->id]);
    }
}
