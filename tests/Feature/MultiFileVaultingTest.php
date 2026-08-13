<?php

namespace Tests\Feature;

use App\Models\Part;
use App\Models\PpapPackage;
use App\Models\PpapElementFile;
use App\Models\User;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MultiFileVaultingTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();
        
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $this->adminUser = User::create([
            'name' => 'Admin Multi Vault User',
            'email' => 'admin_multi_' . time() . '@example.com',
            'password' => Hash::make('password'),
        ]);
        $this->adminUser->roles()->attach($adminRole);
    }

    public function test_can_upload_multiple_vault_files_with_document_tags_to_single_element()
    {
        Storage::fake('public');

        $part = Part::create(['part_number' => 'MULTI-PART-001', 'name' => 'Multi File Part', 'status' => 'active', 'owner_id' => $this->adminUser->id]);
        $package = $part->primary_ppap_package;
        $element = $package->elements->where('element_name', 'Records of Material / Performance Test Results')->first() ?? $package->elements->first();

        // Upload File #1 (Steel Mill Cert)
        $file1 = UploadedFile::fake()->create('steel_mill_cert.pdf', 500, 'application/pdf');
        $this->actingAs($this->adminUser)->put(route('ppap.elements.update', [$package, $element]), [
            'file' => $file1,
            'document_tag' => 'Raw Material Cert',
            'expiration_date' => now()->addYear()->format('Y-m-d'),
            'status' => 'approved',
            'comments' => 'Steel chemical analysis verified',
        ]);

        // Upload File #2 (Zinc Plating Thickness Cert)
        $file2 = UploadedFile::fake()->create('zinc_plating_cert.pdf', 300, 'application/pdf');
        $this->actingAs($this->adminUser)->put(route('ppap.elements.update', [$package, $element]), [
            'file' => $file2,
            'document_tag' => 'Plating Cert',
            'expiration_date' => now()->addMonths(6)->format('Y-m-d'),
            'status' => 'approved',
            'comments' => 'Plating thickness 12 microns verified',
        ]);

        $element->refresh();

        $this->assertCount(2, $element->files);
        $this->assertEquals('Raw Material Cert', $element->files[0]->document_tag);
        $this->assertEquals('Plating Cert', $element->files[1]->document_tag);

        // Test preview route for individual attachment
        $previewResp = $this->actingAs($this->adminUser)->get(route('ppap.element-files.preview', $element->files[1]));
        $previewResp->assertStatus(200);
        $previewResp->assertHeader('Content-Disposition', 'inline; filename="zinc_plating_cert.pdf"');
    }

    public function test_can_delete_individual_vault_attachment_file()
    {
        Storage::fake('public');

        $part = Part::create(['part_number' => 'MULTI-DEL-001', 'name' => 'Delete File Part', 'status' => 'active', 'owner_id' => $this->adminUser->id]);
        $package = $part->primary_ppap_package;
        $element = $package->elements->first();

        $file = UploadedFile::fake()->create('temp_cert.pdf', 200, 'application/pdf');
        $this->actingAs($this->adminUser)->put(route('ppap.elements.update', [$package, $element]), [
            'file' => $file,
            'document_tag' => 'General Document',
            'status' => 'submitted',
        ]);

        $element->refresh();
        $vaultFile = $element->files->first();
        $this->assertNotNull($vaultFile);

        $delResp = $this->actingAs($this->adminUser)->delete(route('ppap.element-files.destroy', $vaultFile));
        $delResp->assertRedirect(route('ppap.show', $package));

        $this->assertDatabaseMissing('ppap_element_files', ['id' => $vaultFile->id]);
    }
}
