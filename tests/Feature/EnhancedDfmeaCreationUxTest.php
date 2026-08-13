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

class EnhancedDfmeaCreationUxTest extends TestCase
{
    use RefreshDatabase;

    protected User $engineer;

    protected function setUp(): void
    {
        parent::setUp();
        
        $engRole = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineer']);
        $this->engineer = User::create([
            'name' => 'DFMEA UX Engineer',
            'email' => 'dfmea_ux_' . time() . '@example.com',
            'password' => Hash::make('password'),
        ]);
        $this->engineer->roles()->attach($engRole);
    }

    public function test_can_create_dfmea_header_with_zero_friction_auto_fill()
    {
        $part = Part::create(['part_number' => 'UX-DFMEA-001', 'name' => 'Turbo Charger Housing', 'status' => 'active', 'owner_id' => $this->engineer->id]);
        $drawing = Drawing::create(['part_id' => $part->id, 'drawing_number' => 'DRW-UX-001', 'title' => 'Turbo Blueprint', 'status' => 'active', 'owner_id' => $this->engineer->id]);

        $response = $this->actingAs($this->engineer)->post(route('dfmea.store'), [
            'part_id' => $part->id,
            // Number, Title, Revision, Description left blank to test zero-friction auto-fill!
        ]);

        $dfmea = Dfmea::where('part_id', $part->id)->first();
        $this->assertNotNull($dfmea);
        $response->assertRedirect(route('dfmea.show', $dfmea));

        // Verify Auto-Generated Metadata
        $this->assertEquals('DFMEA-UX-DFMEA-001', $dfmea->number);
        $this->assertEquals('DFMEA-UX-DFMEA-001', $dfmea->document_number);
        $this->assertEquals('DFMEA: Turbo Charger Housing (UX-DFMEA-001)', $dfmea->title);
        $this->assertEquals($drawing->id, $dfmea->drawing_id);
    }
}
