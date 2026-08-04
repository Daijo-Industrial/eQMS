<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Role;

class ComprehensiveViewsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
    }

    public function test_all_eqms_index_views_render_successfully()
    {
        $user = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $user->roles()->attach($adminRole);

        $routes = [
            'dashboard',
            'approvals.index',
            'change-requests.index',
            'ppap.index',
            'suppliers.index',
            'dfmea.index',
            'pfmea.index',
            'process-flows.index',
            'control-plans.index',
            'work-instructions.index',
            'audit.index',
            'admin.users.index',
        ];

        foreach ($routes as $routeName) {
            $response = $this->actingAs($user)->get(route($routeName));
            $response->assertStatus(200);
        }
    }
}
