<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => 'admin',
                'display_name' => 'Administrator',
                'description' => 'Full system access including user management and workflow configuration.',
            ],
            [
                'name' => 'engineering',
                'display_name' => 'Engineering',
                'description' => 'Manages parts, drawings, engineering changes, and design FMEAs.',
            ],
            [
                'name' => 'quality_engineer',
                'display_name' => 'Quality Engineer',
                'description' => 'Manages PPAP packages, control plans, process FMEAs, and approvals.',
            ],
            [
                'name' => 'supplier',
                'display_name' => 'Supplier',
                'description' => 'Limited access for supplier-related PPAP submissions.',
            ],
            [
                'name' => 'production',
                'display_name' => 'Production',
                'description' => 'Read access to approved work instructions and production release status.',
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['name' => $role['name']],
                $role
            );
        }
    }
}
