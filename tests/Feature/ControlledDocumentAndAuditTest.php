<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\Part;
use App\Models\PpapElement;
use App\Models\PpapElementFile;
use App\Models\PpapPackage;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ControlledDocumentAndAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_controlled_files_are_immutable_after_submission_and_audit_events_are_append_only(): void
    {
        Storage::fake('local');

        $qeRole = Role::firstOrCreate(['name' => 'quality_engineer'], ['display_name' => 'Quality Engineer']);
        $qe = User::factory()->create();
        $qe->roles()->attach($qeRole);

        $part = Part::create(['part_number' => 'PRT-DOC-01', 'name' => 'Housing', 'owner_id' => $qe->id]);
        $ppap = PpapPackage::create(['part_id' => $part->id, 'level' => 3, 'status' => 'submitted', 'owner_id' => $qe->id]);
        $element = PpapElement::create([
            'ppap_package_id' => $ppap->id,
            'element_type' => 'element_1',
            'element_name' => 'Design Records',
            'approval_status' => 'approved',
        ]);

        $file = UploadedFile::fake()->create('design.pdf', 100, 'application/pdf');
        $this->actingAs($qe)->put(route('ppap.elements.update', [$ppap, $element]), [
            'file' => $file,
            'status' => 'approved',
        ])->assertRedirect();

        $vaultFile = PpapElementFile::where('ppap_element_id', $element->id)->firstOrFail();
        $this->assertNotEmpty($vaultFile->sha256);

        // Cannot delete an approved vault file
        $this->actingAs($qe)->delete(route('ppap.element-files.destroy', $vaultFile))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('ppap_element_files', ['id' => $vaultFile->id]);

        // AuditEvent is append-only
        $audit = AuditEvent::latest('id')->firstOrFail();
        $this->assertNotNull($audit->request_id);

        $this->expectException(RuntimeException::class);
        $audit->update(['reason' => 'tampered']);
    }
}
