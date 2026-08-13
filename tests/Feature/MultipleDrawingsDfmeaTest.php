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
}
