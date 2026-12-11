<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuidebookAccessAndRenderingTest extends TestCase
{
    use RefreshDatabase;

    protected function makeUserWithRole(string $roleName): User
    {
        $role = Role::firstOrCreate(
            ['name' => $roleName],
            ['display_name' => ucwords(str_replace('_', ' ', $roleName)), 'description' => $roleName]
        );
        $user = User::factory()->create();
        $user->roles()->attach($role);

        return $user;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('guidebook.index'))->assertRedirect(route('login'));
    }

    public function test_internal_roles_default_to_own_role_guide_and_can_read_module_docs(): void
    {
        $qe = $this->makeUserWithRole('quality_engineer');

        $this->actingAs($qe)
            ->get(route('guidebook.index'))
            ->assertOk()
            ->assertSee('eQMS', false)
            ->assertSee('Back to App', false)
            ->assertSee('On this page', false)
            ->assertSee('id="what-you-can-do"', false)
            ->assertSee('Quality Engineer Guide', false)
            ->assertSee('Recommended for your role', false)
            ->assertSee('Before Creating a Part', false)
            ->assertSee('Parts, Revisions &amp; BOM', false)
            ->assertDontSee('Users &amp; Roles', false)
            ->assertDontSee('fonts.googleapis.com', false);

        $this->actingAs($qe)
            ->get(route('guidebook.index', ['section' => 'module-parts-bom']))
            ->assertOk()
            ->assertSee('Module Guide: Parts, Revisions &amp; BOM Hierarchy', false)
            ->assertSee('BOM &amp; Where-Used', false);

        // Sidebar and header help link appear on dashboard with new-tab and no Google Fonts
        $this->actingAs($qe)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('guidebook.index'), false)
            ->assertSee('target="_blank"', false)
            ->assertSee('title="User Guidebook"', false)
            ->assertDontSee('fonts.googleapis.com', false);
    }

    public function test_supplier_only_sees_supplier_and_getting_started_sections_and_cannot_access_internal_docs(): void
    {
        $supplier = $this->makeUserWithRole('supplier');

        $this->actingAs($supplier)
            ->get(route('guidebook.index'))
            ->assertOk()
            ->assertSee('Supplier Portal Guide', false)
            ->assertSee('Getting Started &amp; Handoffs', false)
            ->assertDontSee('Before Creating a Part', false)
            ->assertDontSee('Change Management (ECN/4M)', false);

        $this->actingAs($supplier)
            ->get(route('guidebook.index', ['section' => 'module-parts-bom']))
            ->assertForbidden();

        $this->actingAs($supplier)
            ->get(route('guidebook.index', ['section' => 'role-admin']))
            ->assertForbidden();
    }

    public function test_invalid_or_traversal_section_slug_returns_404(): void
    {
        $admin = $this->makeUserWithRole('admin');

        $this->actingAs($admin)
            ->get(route('guidebook.index', ['section' => '../../.env']))
            ->assertNotFound();

        $this->actingAs($admin)
            ->get(route('guidebook.index', ['section' => 'does-not-exist']))
            ->assertNotFound();
    }

    public function test_indonesian_localization_switches_content_ui_labels_and_persists_in_session(): void
    {
        $qe = $this->makeUserWithRole('quality_engineer');

        $this->actingAs($qe)
            ->get(route('guidebook.index', ['lang' => 'id']))
            ->assertOk()
            ->assertSee('Panduan Quality Engineer', false)
            ->assertSee('Kembali ke Aplikasi', false)
            ->assertSee('Di halaman ini', false)
            ->assertSee('Direkomendasikan untuk role Anda', false)
            ->assertSee('Sebelum Membuat Part', false)
            ->assertSee('Panduan Role', false);

        // Session remembers Indonesian when navigating to another section without ?lang=id
        $this->actingAs($qe)
            ->get(route('guidebook.index', ['section' => 'module-parts-bom']))
            ->assertOk()
            ->assertSee('Panduan Modul: Parts, Revisions &amp; BOM Hierarchy', false)
            ->assertSee('Form Part Master', false);

        // Supplier isolation still applies in Indonesian mode
        $supplier = $this->makeUserWithRole('supplier');
        $this->actingAs($supplier)
            ->get(route('guidebook.index', ['lang' => 'id']))
            ->assertOk()
            ->assertSee('Panduan Portal Supplier', false)
            ->assertDontSee('Sebelum Membuat Part', false);
        $this->actingAs($supplier)
            ->get(route('guidebook.index', ['section' => 'module-parts-bom', 'lang' => 'id']))
            ->assertForbidden();
    }
}
