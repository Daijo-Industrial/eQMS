<?php

namespace Tests\Feature;

use App\Models\Part;
use App\Models\PpapPackage;
use App\Models\PpapElement;
use App\Models\PpapElementFile;
use App\Models\User;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class VaultDocumentCardManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $engineer;
    protected User $qualityLead;
    protected Part $part;
    protected PpapPackage $ppap;
    protected PpapElement $element;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $engRole = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineer']);
        $qualRole = Role::firstOrCreate(['name' => 'quality_engineer'], ['display_name' => 'Quality Engineer']);

        $this->engineer = User::create([
            'name' => 'Lead Engineer',
            'email' => 'eng_' . time() . '@example.com',
            'password' => Hash::make('password'),
        ]);
        $this->engineer->roles()->attach($engRole);

        $this->qualityLead = User::create([
            'name' => 'Quality Lead Auditor',
            'email' => 'qual_' . time() . '@example.com',
            'password' => Hash::make('password'),
        ]);
        $this->qualityLead->roles()->attach($qualRole);

        $this->part = Part::create([
            'part_number' => 'VAULT-PRT-001',
            'name' => 'High Pressure Turbine Hub',
            'status' => 'active',
            'owner_id' => $this->engineer->id,
        ]);

        $this->ppap = PpapPackage::create([
            'part_id' => $this->part->id,
            'level' => 3,
            'status' => 'draft',
            'owner_id' => $this->engineer->id,
        ]);

        $this->element = PpapElement::create([
            'ppap_package_id' => $this->ppap->id,
            'element_name' => 'Material / Performance Test Results',
            'element_type' => 'material_test',
            'approval_status' => 'pending',
        ]);
    }

    public function test_can_upload_vault_document_with_sha256_and_expiration()
    {
        $file = UploadedFile::fake()->create('raw_material_mill_cert.pdf', 1500, 'application/pdf');

        $response = $this->actingAs($this->engineer)->put(route('ppap.elements.update', [$this->ppap, $this->element]), [
            'file' => $file,
            'document_tag' => 'Raw Material Cert',
            'expiration_date' => '2028-06-30',
            'status' => 'submitted',
            'comments' => 'Heat #4402 Nickel Alloy 718 Cert',
        ]);

        $response->assertRedirect(route('ppap.show', $this->ppap));

        $vaultFile = PpapElementFile::where('ppap_element_id', $this->element->id)->latest()->first();
        $this->assertNotNull($vaultFile);
        $this->assertEquals('raw_material_mill_cert.pdf', $vaultFile->file_name);
        $this->assertEquals('Raw Material Cert', $vaultFile->document_tag);
        $this->assertEquals('2028-06-30', $vaultFile->expiration_date->format('Y-m-d'));
        $this->assertNotEmpty($vaultFile->sha256);
        $this->assertEquals(64, strlen($vaultFile->sha256));
        $this->assertFalse($vaultFile->is_expired);
        $this->assertGreaterThan(0, $vaultFile->days_until_expiration);
    }

    public function test_can_perform_file_level_audit_signoff_with_remarks()
    {
        $file = UploadedFile::fake()->create('plating_salt_spray.pdf', 800, 'application/pdf');

        $vaultFile = $this->element->files()->create([
            'file_path' => 'ppap_elements/plating_salt_spray.pdf',
            'file_name' => 'plating_salt_spray.pdf',
            'file_size' => 800 * 1024,
            'sha256' => hash('sha256', 'fake-content'),
            'document_tag' => 'Plating Cert',
            'expiration_date' => '2027-12-31',
            'approval_status' => 'submitted',
            'uploaded_by' => $this->engineer->id,
        ]);

        $response = $this->actingAs($this->qualityLead)->post(route('ppap.element-files.audit', $vaultFile), [
            'approval_status' => 'approved',
            'audit_remarks' => '720hr ASTM B117 salt spray test passed without red rust.',
        ]);

        $response->assertRedirect();

        $vaultFile->refresh();
        $this->assertEquals('approved', $vaultFile->approval_status);
        $this->assertEquals('720hr ASTM B117 salt spray test passed without red rust.', $vaultFile->audit_remarks);
        $this->assertEquals($this->qualityLead->id, $vaultFile->reviewer_id);
        $this->assertNotNull($vaultFile->reviewed_at);

        // Verify parent element synced to approved
        $this->element->refresh();
        $this->assertEquals('approved', is_object($this->element->approval_status) ? $this->element->approval_status->value : (string)$this->element->approval_status);
    }

    public function test_can_edit_vault_document_metadata_and_replace_file()
    {
        $vaultFile = $this->element->files()->create([
            'file_path' => 'ppap_elements/old_doc.pdf',
            'file_name' => 'old_doc.pdf',
            'file_size' => 500,
            'sha256' => hash('sha256', 'old'),
            'document_tag' => 'General Document',
            'expiration_date' => '2026-08-01',
            'approval_status' => 'submitted',
            'version' => 1,
            'uploaded_by' => $this->engineer->id,
        ]);

        $disk = config('filesystems.controlled_disk', 'local');
        Storage::fake($disk);
        Storage::disk($disk)->put('ppap_elements/old_doc.pdf', 'old content');

        $newFile = UploadedFile::fake()->create('revised_heat_treat.pdf', 900, 'application/pdf');

        $response = $this->actingAs($this->engineer)->put(route('ppap.element-files.update', $vaultFile), [
            'document_tag' => 'Heat Treat Report',
            'expiration_date' => '2029-01-15',
            'audit_remarks' => 'Updated per Auditor findings: added vacuum furnace chart.',
            'replacement_file' => $newFile,
        ]);

        $response->assertRedirect();

        $vaultFile->refresh();
        $this->assertEquals('revised_heat_treat.pdf', $vaultFile->file_name);
        $this->assertEquals('Heat Treat Report', $vaultFile->document_tag);
        $this->assertEquals('2029-01-15', $vaultFile->expiration_date->format('Y-m-d'));
        $this->assertEquals('Updated per Auditor findings: added vacuum furnace chart.', $vaultFile->audit_remarks);
        $this->assertEquals(2, $vaultFile->version);
        $this->assertFalse(Storage::disk($disk)->exists('ppap_elements/old_doc.pdf'));
    }

    public function test_can_download_vault_document()
    {
        $filePath = 'ppap_elements/cmm_layout_report.pdf';
        Storage::disk('public')->put($filePath, 'PDF CMM DATA CONTENT');

        $vaultFile = $this->element->files()->create([
            'file_path' => $filePath,
            'file_name' => 'cmm_layout_report.pdf',
            'file_size' => 1024,
            'sha256' => hash('sha256', 'PDF CMM DATA CONTENT'),
            'document_tag' => 'CMM Cavity Layout',
            'uploaded_by' => $this->engineer->id,
        ]);

        $response = $this->actingAs($this->engineer)->get(route('ppap.element-files.download', $vaultFile));

        $response->assertOk();
        $this->assertTrue($response->headers->get('content-disposition') !== null);
        $this->assertStringContainsString('cmm_layout_report.pdf', $response->headers->get('content-disposition'));
    }

    public function test_expiration_status_calculation_and_overdue_alerts()
    {
        $expiredFile = $this->element->files()->create([
            'file_path' => 'ppap_elements/expired.pdf',
            'file_name' => 'expired_cert.pdf',
            'expiration_date' => now()->subDays(10)->format('Y-m-d'),
            'uploaded_by' => $this->engineer->id,
        ]);

        $expiringSoonFile = $this->element->files()->create([
            'file_path' => 'ppap_elements/expiring_soon.pdf',
            'file_name' => 'expiring_soon_cert.pdf',
            'expiration_date' => now()->addDays(15)->format('Y-m-d'),
            'uploaded_by' => $this->engineer->id,
        ]);

        $validFile = $this->element->files()->create([
            'file_path' => 'ppap_elements/valid.pdf',
            'file_name' => 'valid_cert.pdf',
            'expiration_date' => now()->addYears(2)->format('Y-m-d'),
            'uploaded_by' => $this->engineer->id,
        ]);

        $this->assertTrue($expiredFile->is_expired, 'expiredFile should be expired');
        $this->assertLessThan(0, $expiredFile->days_until_expiration, 'expiredFile days_until should be negative');

        $this->assertFalse($expiringSoonFile->is_expired, 'expiringSoonFile should not be expired');
        $this->assertTrue($expiringSoonFile->expires_soon, 'expiringSoonFile should be expiring soon');
        $this->assertLessThanOrEqual(30, $expiringSoonFile->days_until_expiration, 'expiringSoonFile days should be <= 30');

        $this->assertFalse($validFile->is_expired, 'validFile should not be expired');
        $this->assertFalse($validFile->expires_soon, 'validFile should not be expiring soon');
        $this->assertGreaterThan(30, $validFile->days_until_expiration, 'validFile days should be > 30');

        // Check view rendering
        $viewResponse = $this->actingAs($this->qualityLead)->get(route('ppap.show', $this->ppap));
        $viewResponse->assertOk();
        $viewResponse->assertSee('expired_cert.pdf');
        $viewResponse->assertSee('expiring_soon_cert.pdf');
        $viewResponse->assertSee('valid_cert.pdf');
    }
}
