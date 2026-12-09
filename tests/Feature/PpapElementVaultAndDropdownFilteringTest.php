<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Part;
use App\Models\Drawing;
use App\Models\Role;
use App\Models\PpapPackage;
use App\Models\ControlPlan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Testing\RefreshDatabase;

class PpapElementVaultAndDropdownFilteringTest extends TestCase
{
    use RefreshDatabase;

    public function test_part_dropdowns_display_status_context_across_quality_creation_views()
    {
        $user = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'quality_engineer'], ['display_name' => 'Quality Engineer']);
        $user->roles()->attach($role);

        $activePart = Part::create(['part_number' => 'PRT-ACT-001', 'name' => 'Active Wheel Hub', 'status' => 'active', 'owner_id' => $user->id]);
        $draftPart = Part::create(['part_number' => 'PRT-DFT-002', 'name' => 'Draft Valve Cover', 'status' => 'draft', 'owner_id' => $user->id]);

        $routes = ['dfmea.create', 'pfmea.create', 'process-flows.create', 'control-plans.create', 'work-instructions.create', 'ppap.create'];

        foreach ($routes as $routeName) {
            $response = $this->actingAs($user)->get(route($routeName));
            $response->assertStatus(200);
            $response->assertSee('PRT-ACT-001 - Active Wheel Hub');
            $response->assertSee('PRT-DFT-002 - Draft Valve Cover');
        }
    }

    public function test_work_instructions_creation_view_has_part_control_plan_filtering()
    {
        $user = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'quality_engineer'], ['display_name' => 'Quality Engineer']);
        $user->roles()->attach($role);

        $part = Part::create(['part_number' => 'PRT-FIL-001', 'name' => 'Filtered Part', 'status' => 'active', 'owner_id' => $user->id]);
        $cp = ControlPlan::create(['part_id' => $part->id, 'title' => 'Filtered Control Plan', 'status' => 'active', 'owner_id' => $user->id]);

        $response = $this->actingAs($user)->get(route('work-instructions.create'));
        $response->assertStatus(200);
        $response->assertSee('x-data="{ selectedPartId: \'\' }"', false);
        $response->assertSee('Filtered Control Plan');
    }

    public function test_ppap_element_file_upload_and_status_update()
    {
        $disk = config('filesystems.controlled_disk', 'local');
        Storage::fake($disk);

        $user = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'quality_engineer'], ['display_name' => 'Quality Engineer']);
        $user->roles()->attach($role);

        $part = Part::create(['part_number' => 'PRT-PPAP-001', 'name' => 'PPAP Test Part', 'status' => 'active', 'owner_id' => $user->id]);
        $ppap = PpapPackage::create(['part_id' => $part->id, 'level' => 3, 'status' => 'in_progress', 'owner_id' => $user->id]);
        $element = $ppap->elements()->create(['element_type' => 'dimensional_results', 'element_name' => 'Dimensional Results', 'approval_status' => 'pending']);

        $file = UploadedFile::fake()->create('dimensional_inspection_report.pdf', 500, 'application/pdf');

        $response = $this->actingAs($user)->put(route('ppap.elements.update', [$ppap, $element]), [
            'file' => $file,
            'status' => 'approved',
            'comments' => '100% dimensions within tolerance per CMM report',
        ]);

        $response->assertRedirect(route('ppap.show', $ppap));

        $element->refresh();
        $this->assertEquals('approved', $element->approval_status?->value ?? $element->approval_status);
        $this->assertEquals('dimensional_inspection_report.pdf', $element->file_name);
        $this->assertNotNull($element->file_path);
        Storage::disk($disk)->assertExists($element->file_path);
    }
}
