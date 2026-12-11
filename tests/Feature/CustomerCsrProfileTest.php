<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Part;
use App\Models\PpapPackage;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerCsrProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function makeAdmin(): User
    {
        $role = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Admin', 'description' => 'Admin']);
        $user = User::factory()->create();
        $user->roles()->attach($role);

        return $user;
    }

    public function test_customer_csr_profile_and_default_level_wire_into_auto_initialized_ppap(): void
    {
        $admin = $this->makeAdmin();
        $customer = Customer::create([
            'name' => 'Tier-1 OEM Alpha',
            'code' => 'OEM-A',
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->post(route('customers.ppap-config', $customer), [
                'default_submission_level' => 1,
                'ppk_threshold' => 1.67,
                'cpk_threshold' => 1.33,
                'psw_format' => 'AIAG 4th Ed Custom',
                'imds_required' => true,
                'ppap_config' => [
                    'level_1' => [
                        18 => 'submit',
                        11 => 'waived',
                    ],
                ],
            ])
            ->assertRedirect();

        $customer->refresh();
        $csr = $customer->getCsrProfile();
        $this->assertSame(1, $csr['default_submission_level']);
        $this->assertSame(1.67, $csr['ppk_threshold']);
        $this->assertTrue($csr['imds_required']);
        $this->assertSame('AIAG 4th Ed Custom', $csr['psw_format']);

        $part = Part::create([
            'part_number' => 'P-CSR-01',
            'name' => 'CSR Driven Part',
            'revision' => 'A',
            'customer_id' => $customer->id,
            'status' => 'draft',
        ]);

        $ppap = $part->primary_ppap_package;
        $this->assertSame(1, (int) $ppap->level);
        $this->assertSame('level_1', $ppap->submission_level);

        $this->assertSame('submit', $ppap->elements()->where('element_type', 'element_18')->value('requirement_type'));
        $this->assertSame('waived', $ppap->elements()->where('element_type', 'element_11')->value('requirement_type'));
        $this->assertSame('retain', $ppap->elements()->where('element_type', 'element_4')->value('requirement_type'));
    }

    public function test_manual_ppap_store_syncs_submission_level_and_element_requirements_and_update_resyncs(): void
    {
        $admin = $this->makeAdmin();
        $customer = Customer::create([
            'name' => 'Tier-1 OEM Beta',
            'code' => 'OEM-B',
            'status' => 'active',
            'ppap_config' => [
                'default_submission_level' => 2,
            ],
        ]);
        $part = Part::create([
            'part_number' => 'P-CSR-02',
            'name' => 'Manual PPAP Part',
            'revision' => 'A',
            'customer_id' => $customer->id,
            'status' => 'draft',
        ]);

        // Omitting level uses customer's default (level 2)
        $this->actingAs($admin)
            ->post(route('ppap.store'), [
                'part_id' => $part->id,
            ])
            ->assertRedirect();

        $ppap = PpapPackage::where('part_id', $part->id)->latest('id')->firstOrFail();
        $this->assertSame(2, (int) $ppap->level);
        $this->assertSame('level_2', $ppap->submission_level);
        $this->assertSame('submit', $ppap->elements()->where('element_type', 'element_1')->value('requirement_type'));
        $this->assertSame('retain', $ppap->elements()->where('element_type', 'element_4')->value('requirement_type'));

        // Updating package level to 3 resyncs all elements to submit
        $this->actingAs($admin)
            ->put(route('ppap.update', $ppap), ['level' => 3])
            ->assertRedirect();

        $ppap->refresh();
        $this->assertSame(3, (int) $ppap->level);
        $this->assertSame('level_3', $ppap->submission_level);
        $this->assertSame('submit', $ppap->elements()->where('element_type', 'element_4')->value('requirement_type'));
    }

    public function test_customer_matrix_sync_updates_draft_ppaps_without_touching_approved_and_manual_sync_route_works(): void
    {
        $admin = $this->makeAdmin();
        $customer = Customer::create([
            'name' => 'Sync OEM',
            'code' => 'OEM-SYNC',
            'status' => 'active',
            'ppap_config' => ['default_submission_level' => 3],
        ]);

        $draftPart = Part::create([
            'part_number' => 'P-SYNC-DRAFT',
            'name' => 'Draft Sync Part',
            'revision' => 'A',
            'customer_id' => $customer->id,
            'status' => 'draft',
        ]);
        $draftPpap = $draftPart->primary_ppap_package;

        $approvedPart = Part::create([
            'part_number' => 'P-SYNC-APP',
            'name' => 'Approved Sync Part',
            'revision' => 'A',
            'customer_id' => $customer->id,
            'status' => 'active',
        ]);
        $approvedPpap = $approvedPart->primary_ppap_package;
        $approvedPpap->update(['status' => 'approved']);

        // Without sync checkbox: existing draft PPAP stays submit
        $this->actingAs($admin)
            ->post(route('customers.ppap-config', $customer), [
                'default_submission_level' => 3,
                'ppap_config' => ['level_3' => [13 => 'waived']],
            ])
            ->assertRedirect();
        $this->assertSame('submit', $draftPpap->elements()->where('element_type', 'element_13')->value('requirement_type'));

        // With sync checkbox: draft PPAP updates to waived, approved PPAP stays untouched
        $this->actingAs($admin)
            ->post(route('customers.ppap-config', $customer), [
                'default_submission_level' => 3,
                'sync_existing_ppaps' => 1,
                'ppap_config' => ['level_3' => [13 => 'waived']],
            ])
            ->assertRedirect();
        $this->assertSame('waived', $draftPpap->elements()->where('element_type', 'element_13')->value('requirement_type'));
        $this->assertSame('submit', $approvedPpap->elements()->where('element_type', 'element_13')->value('requirement_type'));

        // Change element 14 to waived, then trigger manual Sync button on draft PPAP
        $customer->update(['ppap_config' => ['default_submission_level' => 3, 'level_3' => [13 => 'waived', 14 => 'waived']]]);
        $this->actingAs($admin)
            ->post(route('ppap.sync-csr', $draftPpap))
            ->assertRedirect();
        $this->assertSame('waived', $draftPpap->elements()->where('element_type', 'element_14')->value('requirement_type'));

        // CSR-waived elements with pending approval_status must render as N/A / Waived and count as fulfilled
        $this->assertTrue($draftPpap->elements()->where('element_type', 'element_14')->firstOrFail()->isWaived());
        $this->assertSame(2, $draftPart->fresh()->audit_readiness['fulfilled']);
        $this->actingAs($admin)
            ->get(route('ppap.show', $draftPpap))
            ->assertOk()
            ->assertSee('N/A / Waived', false)
            ->assertSee('Fulfilled (2)', false);

        // Manual sync refuses to overwrite approved PPAP
        $this->actingAs($admin)
            ->post(route('ppap.sync-csr', $approvedPpap))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame('submit', $approvedPpap->elements()->where('element_type', 'element_14')->value('requirement_type'));
    }
}
