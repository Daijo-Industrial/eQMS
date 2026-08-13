<?php

namespace Tests\Feature;

use App\Models\Part;
use App\Models\PpapPackage;
use App\Models\User;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InternalPartQualityVaultTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();
        
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $this->adminUser = User::create([
            'name' => 'Admin Test User',
            'email' => 'admin_vault_' . time() . '@example.com',
            'password' => Hash::make('password'),
        ]);
        $this->adminUser->roles()->attach($adminRole);
    }

    public function test_part_auto_initializes_primary_ppap_quality_vault_with_18_elements()
    {
        $part = Part::create([
            'part_number' => 'PART-VAULT-001',
            'name' => 'Vault Test Shaft',
            'status' => 'draft',
            'owner_id' => $this->adminUser->id
        ]);

        $readiness = $part->audit_readiness;

        $this->assertEquals(18, $readiness['total']);
        $this->assertEquals(18, $readiness['missing_gaps']);
        $this->assertEquals(0, $readiness['percent']);
        $this->assertNotNull($part->primary_ppap_package);
        $this->assertCount(18, $part->primary_ppap_package->elements);
    }

    public function test_part_quality_vaults_index_displays_audit_readiness_and_gap_filters()
    {
        $part1 = Part::create(['part_number' => 'PART-GAP-101', 'name' => 'Gap Part 1', 'status' => 'active', 'owner_id' => $this->adminUser->id]);
        $part2 = Part::create(['part_number' => 'PART-GAP-102', 'name' => 'Gap Part 2', 'status' => 'active', 'owner_id' => $this->adminUser->id]);

        $response = $this->actingAs($this->adminUser)->get(route('ppap.index'));

        $response->assertStatus(200);
        $response->assertSee('Part Quality Vaults &amp; Audit Gap Maintenance', false);
        $response->assertSee('PART-GAP-101');
        $response->assertSee('PART-GAP-102');
    }

    public function test_can_upload_single_vault_file_and_preview_inline()
    {
        Storage::fake('public');

        $part = Part::create(['part_number' => 'PART-INLINE-001', 'name' => 'Inline Part', 'status' => 'active', 'owner_id' => $this->adminUser->id]);
        $package = $part->primary_ppap_package;
        $element = $package->elements->first();

        $file = UploadedFile::fake()->create('material_test_cert.pdf', 500, 'application/pdf');

        $response = $this->actingAs($this->adminUser)->put(route('ppap.elements.update', [$package, $element]), [
            'file' => $file,
            'status' => 'approved',
            'comments' => 'Material cert verified for heat #8892',
        ]);

        $response->assertRedirect(route('ppap.show', $package));
        $element->refresh();

        $this->assertEquals('approved', $element->approval_status->value ?? (string)$element->approval_status);
        $this->assertNotNull($element->file_path);

        // Test inline PDF preview route
        $previewResponse = $this->actingAs($this->adminUser)->get(route('ppap.elements.preview', $element));
        $previewResponse->assertStatus(200);
        $previewResponse->assertHeader('Content-Disposition', 'inline; filename="material_test_cert.pdf"');
    }

    public function test_can_batch_vault_legacy_pdf_documents()
    {
        Storage::fake('public');

        $part = Part::create(['part_number' => 'PART-BATCH-001', 'name' => 'Batch Part', 'status' => 'active', 'owner_id' => $this->adminUser->id]);
        $package = $part->primary_ppap_package;
        $el1 = $package->elements[0];
        $el2 = $package->elements[1];

        $file1 = UploadedFile::fake()->create('drawing_balloon.pdf', 300, 'application/pdf');
        $file2 = UploadedFile::fake()->create('cmm_layout_report.pdf', 400, 'application/pdf');

        $response = $this->actingAs($this->adminUser)->post(route('ppap.batch-vault', $package), [
            'uploads' => [
                0 => [
                    'element_id' => $el1->id,
                    'file' => $file1,
                    'status' => 'submitted',
                    'comments' => 'Drawing legacy upload',
                ],
                1 => [
                    'element_id' => $el2->id,
                    'file' => $file2,
                    'status' => 'approved',
                    'comments' => 'CMM layout report verified',
                ],
            ]
        ]);

        $response->assertRedirect(route('ppap.show', $package));
        
        $el1->refresh();
        $el2->refresh();

        $this->assertNotNull($el1->file_path);
        $this->assertNotNull($el2->file_path);
    }
}
