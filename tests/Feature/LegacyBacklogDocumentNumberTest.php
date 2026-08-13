<?php

namespace Tests\Feature;

use App\Models\Part;
use App\Models\Dfmea;
use App\Models\User;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LegacyBacklogDocumentNumberTest extends TestCase
{
    use RefreshDatabase;

    protected User $engineer;

    protected function setUp(): void
    {
        parent::setUp();
        
        $engRole = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineer']);
        $this->engineer = User::create([
            'name' => 'Legacy Backlog Engineer',
            'email' => 'legacy_backlog_' . time() . '@example.com',
            'password' => Hash::make('password'),
        ]);
        $this->engineer->roles()->attach($engRole);
    }

    public function test_can_input_custom_legacy_document_control_number_on_create()
    {
        $part = Part::create(['part_number' => 'LEGACY-PART-001', 'name' => 'Legacy Axle Bracket', 'status' => 'active', 'owner_id' => $this->engineer->id]);

        $response = $this->actingAs($this->engineer)->post(route('dfmea.store'), [
            'part_id' => $part->id,
            'number' => 'DFMEA-LEGACY-2022-094',
            'title' => 'DFMEA for Legacy Axle Bracket',
        ]);

        $dfmea = Dfmea::where('part_id', $part->id)->first();
        $this->assertNotNull($dfmea);
        $response->assertRedirect(route('dfmea.show', $dfmea));

        // Verify explicit legacy control number is saved
        $this->assertEquals('DFMEA-LEGACY-2022-094', $dfmea->number);
        $this->assertEquals('DFMEA-LEGACY-2022-094', $dfmea->document_number);
    }

    public function test_can_update_document_control_number_on_edit()
    {
        $part = Part::create(['part_number' => 'LEGACY-PART-002', 'name' => 'Legacy Valve', 'status' => 'active', 'owner_id' => $this->engineer->id]);
        $dfmea = Dfmea::create(['part_id' => $part->id, 'number' => 'DFMEA-0005', 'title' => 'Legacy Valve Risk Analysis', 'status' => 'active', 'owner_id' => $this->engineer->id]);

        $response = $this->actingAs($this->engineer)->put(route('dfmea.update', $dfmea), [
            'number' => 'DFMEA-HISTORIC-99',
            'title' => 'Updated Title',
        ]);

        $response->assertRedirect(route('dfmea.show', $dfmea));

        $dfmea->refresh();
        $this->assertEquals('DFMEA-HISTORIC-99', $dfmea->number);
        $this->assertEquals('DFMEA-HISTORIC-99', $dfmea->document_number);
    }
}
