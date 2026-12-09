<?php

namespace Tests\Feature;

use App\Enums\RevisionState;
use App\Models\Part;
use App\Models\PartRevision;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GlobalSearchAndUiOverhaulTest extends TestCase
{
    use RefreshDatabase;

    public function test_global_search_respects_production_and_supplier_isolation(): void
    {
        $engRole = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineering']);
        $prodRole = Role::firstOrCreate(['name' => 'production'], ['display_name' => 'Production']);
        $supRole = Role::firstOrCreate(['name' => 'supplier'], ['display_name' => 'Supplier']);

        $eng = User::factory()->create();
        $eng->roles()->attach($engRole);
        $prod = User::factory()->create();
        $prod->roles()->attach($prodRole);
        $supplier = Supplier::create(['name' => 'Sup X', 'code' => 'SX', 'status' => 'active']);
        $supUser = User::factory()->create(['supplier_id' => $supplier->id]);
        $supUser->roles()->attach($supRole);

        $draftPart = Part::create(['part_number' => 'PRT-SRCH-DRAFT', 'name' => 'Draft Search', 'status' => 'draft', 'owner_id' => $eng->id]);
        PartRevision::create(['part_id' => $draftPart->id, 'revision' => 'A', 'state' => RevisionState::DRAFT->value, 'created_by' => $eng->id]);

        $relPart = Part::create(['part_number' => 'PRT-SRCH-REL', 'name' => 'Released Search', 'status' => 'active', 'owner_id' => $eng->id]);
        PartRevision::create(['part_id' => $relPart->id, 'revision' => 'A', 'state' => RevisionState::RELEASED->value, 'created_by' => $eng->id]);

        // Engineering sees both
        $this->actingAs($eng)->getJson(route('search', ['q' => 'PRT-SRCH']))
            ->assertOk()
            ->assertJsonCount(2, 'results');

        // Production sees only released
        $this->actingAs($prod)->getJson(route('search', ['q' => 'PRT-SRCH']))
            ->assertOk()
            ->assertJsonCount(1, 'results')
            ->assertJsonFragment(['title' => 'PRT-SRCH-REL — Released Search']);

        // Supplier sees zero internal parts
        $this->actingAs($supUser)->getJson(route('search', ['q' => 'PRT-SRCH']))
            ->assertOk()
            ->assertJsonCount(0, 'results');
    }

    public function test_parts_show_renders_release_gate_and_apqp_gates(): void
    {
        $engRole = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineering']);
        $eng = User::factory()->create();
        $eng->roles()->attach($engRole);

        $part = Part::create(['part_number' => 'PRT-UI-01', 'name' => 'UI Workspace Part', 'status' => 'draft', 'owner_id' => $eng->id]);
        PartRevision::create(['part_id' => $part->id, 'revision' => 'A', 'state' => RevisionState::DRAFT->value, 'created_by' => $eng->id]);

        $this->actingAs($eng)->get(route('parts.show', $part))
            ->assertOk()
            ->assertSee('Production Release Gate')
            ->assertSee('6-Gate APQP Lifecycle')
            ->assertSee('Gate 1')
            ->assertSee('Traceability Matrix');
    }
}
