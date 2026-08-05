<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Part;
use App\Models\Drawing;
use App\Models\Dfmea;
use App\Models\Pfmea;
use App\Models\ProcessFlow;
use App\Models\ControlPlan;
use App\Models\WorkInstruction;
use App\Models\Role;
use Illuminate\Http\Testing\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Testing\RefreshDatabase;

class UpstreamChangePropagationTest extends TestCase
{
    use RefreshDatabase;

    public function test_drawing_revision_upload_propagates_downstream_status_changes()
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $user->roles()->attach($adminRole);

        $part = Part::create(['part_number' => 'PRT-PROP-' . time(), 'name' => 'Propagating Part', 'status' => 'active', 'owner_id' => $user->id]);
        $drawing = Drawing::create(['drawing_number' => 'DRW-PROP-001', 'title' => 'Main Drawing', 'part_id' => $part->id, 'status' => 'active', 'owner_id' => $user->id]);

        $dfmea = Dfmea::create(['title' => 'Design FMEA', 'part_id' => $part->id, 'status' => 'active', 'owner_id' => $user->id]);
        $pfmea = Pfmea::create(['title' => 'Process FMEA', 'part_id' => $part->id, 'status' => 'active', 'owner_id' => $user->id]);
        $flow = ProcessFlow::create(['title' => 'Assembly Flow', 'part_id' => $part->id, 'status' => 'active', 'owner_id' => $user->id]);
        $cp = ControlPlan::create(['title' => 'Quality Control Plan', 'part_id' => $part->id, 'status' => 'active', 'owner_id' => $user->id]);
        $wi = WorkInstruction::create(['title' => 'Torque Operation SOP', 'content' => 'Step 1...', 'part_id' => $part->id, 'status' => 'active', 'locked' => false, 'owner_id' => $user->id]);

        $file = File::create('drawing_rev_b.pdf', 300);

        // Upload drawing revision
        $response = $this->actingAs($user)->post(route('drawings.revisions.store', $drawing), [
            'revision' => 'B.1',
            'changes' => 'Modifying bore tolerances',
            'file' => $file
        ]);

        $response->assertRedirect(route('drawings.show', $drawing));

        // Assert downstream entity status updates
        $dfmea->refresh();
        $this->assertEquals('review_required', $dfmea->status?->value ?? $dfmea->status);

        $pfmea->refresh();
        $this->assertEquals('review_required', $pfmea->status?->value ?? $pfmea->status);

        $flow->refresh();
        $this->assertEquals('review_required', $flow->status?->value ?? $flow->status);

        $cp->refresh();
        $this->assertEquals('outdated', $cp->status?->value ?? $cp->status);

        $wi->refresh();
        $this->assertTrue((bool)$wi->locked);
    }
}
