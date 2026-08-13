<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Part;
use App\Models\User;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerEntityLayerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $this->admin = User::create([
            'name' => 'eQMS Administrator',
            'email' => 'admin_customer_' . time() . '@example.com',
            'password' => Hash::make('password'),
        ]);
        $this->admin->roles()->attach($adminRole);
    }

    public function test_can_create_and_update_customer_account()
    {
        $response = $this->actingAs($this->admin)->post(route('customers.store'), [
            'name' => 'Ford Motor Company',
            'code' => 'CUST-FORD',
            'contact_name' => 'OEM Quality Engineer Lead',
            'contact_email' => 'quality@ford.com',
            'status' => 'active',
        ]);

        $customer = Customer::where('code', 'CUST-FORD')->first();
        $this->assertNotNull($customer);
        $response->assertRedirect(route('customers.show', $customer));

        $this->assertEquals('Ford Motor Company', $customer->name);

        // Test updating customer details
        $updateResponse = $this->actingAs($this->admin)->put(route('customers.update', $customer), [
            'name' => 'Ford Motor Company Global',
            'code' => 'CUST-FORD',
            'status' => 'active',
        ]);

        $updateResponse->assertRedirect(route('customers.show', $customer));
        $customer->refresh();
        $this->assertEquals('Ford Motor Company Global', $customer->name);
    }

    public function test_can_link_part_to_customer_and_store_customer_part_number()
    {
        $customer = Customer::create([
            'name' => 'Caterpillar Inc',
            'code' => 'CUST-CAT',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->post(route('parts.store'), [
            'part_number' => 'INTERNAL-PN-8801',
            'name' => 'Hydraulic Cylinder Piston',
            'revision' => 'A.1',
            'status' => 'active',
            'customer_id' => $customer->id,
            'customer_part_number' => 'CAT-998-3011',
        ]);

        $part = Part::where('part_number', 'INTERNAL-PN-8801')->first();
        $this->assertNotNull($part);
        $response->assertRedirect(route('parts.index'));

        // Verify Customer relationship and Customer Part #
        $this->assertEquals($customer->id, $part->customer_id);
        $this->assertEquals('CAT-998-3011', $part->customer_part_number);
        $this->assertEquals('Caterpillar Inc', $part->customer->name);
    }

    public function test_customer_dynamic_ppap_matrix_resolver()
    {
        $customer = Customer::create([
            'name' => 'General Motors',
            'code' => 'CUST-GM',
            'status' => 'active',
            'ppap_config' => [
                'level_1' => [
                    18 => 'submit', // PSW
                    11 => 'submit', // Appearance
                    1 => 'waived',  // Waived for Level 1
                ],
            ]
        ]);

        // Level 1: Element 18 (PSW) is submit, Element 1 is waived
        $this->assertEquals('submit', $customer->getElementRequirementType(18, 'level_1'));
        $this->assertEquals('waived', $customer->getElementRequirementType(1, 'level_1'));
    }
}
