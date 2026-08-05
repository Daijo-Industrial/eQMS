<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Part;
use App\Models\WorkInstruction;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;

class WorkInstructionLockingTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_lock_and_unlock_work_instruction()
    {
        $user = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $user->roles()->attach($adminRole);

        $part = Part::create(['part_number' => 'PRT-WI-' . time(), 'name' => 'WI Part', 'status' => 'active', 'owner_id' => $user->id]);
        $wi = WorkInstruction::create([
            'title' => 'Assembly Procedure SOP',
            'content' => 'Step 1: Mount bracket...',
            'part_id' => $part->id,
            'status' => 'active',
            'locked' => false,
            'owner_id' => $user->id
        ]);

        // Lock Work Instruction
        $lockResponse = $this->actingAs($user)->post(route('work-instructions.lock', $wi));
        $lockResponse->assertRedirect();
        $wi->refresh();
        $this->assertTrue((bool)$wi->locked);

        // Unlock Work Instruction
        $unlockResponse = $this->actingAs($user)->post(route('work-instructions.unlock', $wi));
        $unlockResponse->assertRedirect();
        $wi->refresh();
        $this->assertFalse((bool)$wi->locked);
    }
}
