<?php

namespace Tests\Feature;

use App\Models\Part;
use App\Models\Drawing;
use App\Models\Dfmea;
use App\Models\User;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MultipleDrawingsDfmeaTest extends TestCase
{
    use RefreshDatabase;

    protected User $engineer;

    protected function setUp(): void
    {
        parent::setUp();
        
        $engRole = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineer']);
        $this->engineer = User::create([
            'name' => 'Multi Drawing Engineer',
            'email' => 'multi_dwg_' . time() . '@example.com',
            'password' => Hash::make('password'),
        ]);
        $this->engineer->roles()->attach($engRole);
    }

    public function test_can_select_specific_drawing_when_part_has_multiple_drawings()
    {
        $part = Part::create(['part_number' => 'MULTI-DWG-001', 'name' => 'Gearbox Housing', 'status' => 'active', 'owner_id' => $this->engineer->id]);
        
        $castingDrawing = Drawing::create(['part_id' => $part->id, 'drawing_number' => 'DRW-CAST-001', 'title' => 'Casting Blueprint', 'status' => 'active', 'owner_id' => $this->engineer->id]);
        $machiningDrawing = Drawing::create(['part_id' => $part->id, 'drawing_number' => 'DRW-MACH-001', 'title' => 'Machining Blueprint', 'status' => 'active', 'owner_id' => $this->engineer->id]);

        // Explicitly select machining drawing (DRW-MACH-001)
        $response = $this->actingAs($this->engineer)->post(route('dfmea.store'), [
            'part_id' => $part->id,
            'drawing_id' => $machiningDrawing->id,
            'title' => 'DFMEA: Machining Process Risk',
        ]);

        $dfmea = Dfmea::where('part_id', $part->id)->first();
        $this->assertNotNull($dfmea);
        $response->assertRedirect(route('dfmea.show', $dfmea));

        // Verify DFMEA is explicitly linked to Machining Drawing
        $this->assertEquals($machiningDrawing->id, $dfmea->drawing_id);
    }

    public function test_warns_and_redirects_if_single_drawing_part_already_has_dfmea()
    {
        $part = Part::create(['part_number' => 'SINGLE-DWG-001', 'name' => 'Single Blueprint Axle', 'status' => 'active', 'owner_id' => $this->engineer->id]);
        $drawing = Drawing::create(['part_id' => $part->id, 'drawing_number' => 'DRW-SINGLE-001', 'title' => 'Axle Blueprint', 'status' => 'active', 'owner_id' => $this->engineer->id]);
        $existingDfmea = Dfmea::create(['part_id' => $part->id, 'drawing_id' => $drawing->id, 'number' => 'DFMEA-SINGLE-001', 'title' => 'Existing Axle DFMEA', 'status' => 'active', 'owner_id' => $this->engineer->id]);

        // Attempt to create a duplicate DFMEA for the same single-drawing part
        $response = $this->actingAs($this->engineer)->post(route('dfmea.store'), [
            'part_id' => $part->id,
        ]);

        // Verify engineer is redirected to the existing DFMEA with a creation blocked error
        $response->assertRedirect(route('dfmea.show', $existingDfmea));
        $response->assertSessionHas('error');
    }
}
