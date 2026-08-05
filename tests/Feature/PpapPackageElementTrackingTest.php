<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Part;
use App\Models\PpapPackage;
use App\Models\PpapElement;
use App\Models\Role;
use Illuminate\Http\Testing\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Testing\RefreshDatabase;

class PpapPackageElementTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_ppap_with_18_elements_and_submit()
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $user->roles()->attach($adminRole);

        $part = Part::create(['part_number' => 'PRT-PPAP-' . time(), 'name' => 'PPAP Part', 'status' => 'active', 'owner_id' => $user->id]);

        // 1. Create PPAP Package
        $response = $this->actingAs($user)->post(route('ppap.store'), [
            'part_id' => $part->id,
            'level' => '3'
        ]);

        $ppap = PpapPackage::where('part_id', $part->id)->firstOrFail();
        $response->assertRedirect(route('ppap.show', $ppap));

        // 2. Assert 18 standard AIAG elements created
        $this->assertEquals(18, $ppap->elements()->count());

        // 3. Update an element file and status
        $element = $ppap->elements()->first();
        $file = File::create('msa_study.pdf', 200);

        $updateResponse = $this->actingAs($user)->put(route('ppap.elements.update', ['ppap' => $ppap, 'element' => $element]), [
            'status' => 'approved',
            'comments' => 'Gage R&R study verified clean',
            'file' => $file
        ]);

        $updateResponse->assertRedirect(route('ppap.show', $ppap));

        $element->refresh();
        $this->assertEquals('approved', $element->approval_status?->value ?? $element->approval_status);
        $this->assertEquals('Gage R&R study verified clean', $element->comments);

        // 4. Submit PPAP Package
        $submitResponse = $this->actingAs($user)->post(route('ppap.submit', $ppap));
        $submitResponse->assertRedirect(route('ppap.show', $ppap));

        $ppap->refresh();
        $this->assertEquals('submitted', $ppap->status?->value ?? $ppap->status);
    }
}
