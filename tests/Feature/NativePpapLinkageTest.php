<?php

namespace Tests\Feature;

use App\Models\ChangeRequest;
use App\Models\ControlPlan;
use App\Models\Dfmea;
use App\Models\Drawing;
use App\Models\Part;
use App\Models\Pfmea;
use App\Models\PpapElement;
use App\Models\ProcessFlow;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NativePpapLinkageTest extends TestCase
{
    use RefreshDatabase;

    protected function makeQe(): User
    {
        $role = Role::firstOrCreate(
            ['name' => 'quality_engineer'],
            ['display_name' => 'Quality Engineer', 'description' => 'QE']
        );
        $user = User::factory()->create();
        $user->roles()->attach($role);

        return $user;
    }

    public function test_typed_native_sources_map_all_six_modules_and_prefer_ready_over_draft(): void
    {
        $qe = $this->makeQe();
        $part = Part::create([
            'part_number' => 'NAT-100',
            'name' => 'Native Linkage Part',
            'revision' => 'A',
            'status' => 'active',
        ]);

        // Draft drawing first, active drawing second -> resolver must prefer active!
        Drawing::create(['part_id' => $part->id, 'drawing_number' => 'DWG-DRAFT', 'title' => 'Draft Print', 'status' => 'draft']);
        $activeDrawing = Drawing::create(['part_id' => $part->id, 'drawing_number' => 'DWG-ACTIVE', 'title' => 'Released Print', 'status' => 'active']);

        // Legacy 'Part' affected_entity_type on ChangeRequest (element_2)
        $ecr = ChangeRequest::create([
            'cr_number' => 'ECR-2026-0099',
            'title' => 'Draft ECR',
            'affected_entity_type' => 'Part',
            'affected_entity_id' => $part->id,
            'status' => 'pending',
            'initiator_id' => $qe->id,
        ]);

        $dfmea = Dfmea::create(['part_id' => $part->id, 'title' => 'Main DFMEA', 'status' => 'draft']);
        $flow = ProcessFlow::create(['part_id' => $part->id, 'title' => 'Main Flow', 'revision' => 'A', 'status' => 'active']);
        $pfmea = Pfmea::create(['part_id' => $part->id, 'title' => 'Main PFMEA', 'status' => 'active']);
        $cp = ControlPlan::create(['part_id' => $part->id, 'title' => 'Main CP', 'revision' => 'A', 'type' => 'production', 'status' => 'draft']);

        $ppap = $part->primary_ppap_package;

        // Renaming element_name must NOT break typed native linkage
        $el1 = $ppap->elements()->where('element_type', 'element_1')->firstOrFail();
        $el1->update(['element_name' => 'Renamed Custom Print Record']);

        $resolved1 = $el1->resolveNativeArtifact($part->fresh());
        $this->assertNotNull($resolved1);
        $this->assertSame('ready', $resolved1['state']);
        $this->assertSame($activeDrawing->id, $resolved1['record']->id);
        $this->assertStringContainsString('DWG-ACTIVE', $resolved1['label']);

        // ECR resolves as draft (pending)
        $el2 = $ppap->elements()->where('element_type', 'element_2')->firstOrFail();
        $resolved2 = $el2->resolveNativeArtifact($part->fresh());
        $this->assertNotNull($resolved2);
        $this->assertSame('draft', $resolved2['state']);
        $this->assertSame($ecr->id, $resolved2['record']->id);

        // DFMEA (draft), ProcessFlow (ready), PFMEA (ready), ControlPlan (draft)
        $this->assertSame('draft', $ppap->elements()->where('element_type', 'element_4')->firstOrFail()->resolveNativeArtifact($part->fresh())['state']);
        $this->assertSame('ready', $ppap->elements()->where('element_type', 'element_5')->firstOrFail()->resolveNativeArtifact($part->fresh())['state']);
        $this->assertSame('ready', $ppap->elements()->where('element_type', 'element_6')->firstOrFail()->resolveNativeArtifact($part->fresh())['state']);
        $this->assertSame('draft', $ppap->elements()->where('element_type', 'element_7')->firstOrFail()->resolveNativeArtifact($part->fresh())['state']);

        // Docs Present = 6, Approved = 0
        $readiness = $part->fresh()->audit_readiness;
        $this->assertSame(6, $readiness['fulfilled']);
        $this->assertSame(0, $readiness['approved_count']);
        $this->assertSame(0, (int) $readiness['approved_percent']);

        // PPAP show renders Native Ready, Native (Draft), ECR link, and Docs Present vs Approved
        $this->actingAs($qe)
            ->get(route('ppap.show', $ppap))
            ->assertOk()
            ->assertSee('Native Ready', false)
            ->assertSee('Native (Draft)', false)
            ->assertSee('ECR-2026-0099', false)
            ->assertSee('Docs Present / Approved', false)
            ->assertSee('Approved: 0/18 (0%)', false);
    }

    public function test_hybrid_file_upload_still_works_on_native_element(): void
    {
        Storage::fake('local');

        $qe = $this->makeQe();
        $part = Part::create([
            'part_number' => 'NAT-HYB-1',
            'name' => 'Hybrid Native Part',
            'revision' => 'A',
            'status' => 'active',
        ]);
        Drawing::create(['part_id' => $part->id, 'drawing_number' => 'DWG-HYB-1', 'title' => 'Hybrid Print', 'status' => 'active']);

        $ppap = $part->primary_ppap_package;
        $el1 = $ppap->elements()->where('element_type', 'element_1')->firstOrFail();

        $this->actingAs($qe)
            ->put(route('ppap.elements.update', [$ppap, $el1]), [
                'file' => UploadedFile::fake()->create('signed-drawing.pdf', 100, 'application/pdf'),
                'status' => 'approved',
                'document_tag' => 'Signed Customer Copy',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('ppap_element_files', [
            'ppap_element_id' => $el1->id,
            'file_name' => 'signed-drawing.pdf',
        ]);
        $this->assertSame(1, $part->fresh()->audit_readiness['approved_count']);
    }
}
