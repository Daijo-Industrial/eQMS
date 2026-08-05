<?php

namespace Tests\Feature;

use App\Models\Drawing;
use App\Models\Part;
use App\Models\Role;
use App\Models\User;
use App\Services\ApprovalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApprovalRichPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_approval_show_renders_drawing_file_preview_and_details()
    {
        Storage::fake('local');

        $engineer = User::factory()->create(['name' => 'John Engineer']);
        $engRole = Role::firstOrCreate(['name' => 'engineering'], ['display_name' => 'Engineering', 'description' => 'Engineer']);
        $engineer->roles()->attach($engRole);

        $approver = User::factory()->create(['name' => 'Quality Reviewer']);
        $approverRole = Role::firstOrCreate(['name' => 'quality_engineer'], ['display_name' => 'Quality Engineer', 'description' => 'QE']);
        $approver->roles()->attach($approverRole);

        $part = Part::create([
            'part_number' => 'REV-PREV-01',
            'name' => 'Turbo Charger Housing',
            'revision' => 'A.1',
            'status' => 'active',
            'owner_id' => $engineer->id,
        ]);

        $drawing = Drawing::create([
            'part_id' => $part->id,
            'drawing_number' => 'DRW-TURBO-100',
            'title' => 'Turbo Housing Casting Blueprint',
            'status' => 'draft',
            'owner_id' => $engineer->id,
        ]);

        $drawing->revisions()->create([
            'revision' => 'A.1',
            'file_path' => 'drawings/turbo.pdf',
            'file_name' => 'turbo.pdf',
            'file_size' => 102400,
            'notes' => 'Initial casting blueprint',
            'uploaded_by' => $engineer->id,
        ]);

        // Submit for approval
        $approvalService = app(ApprovalService::class);
        $approval = $approvalService->requestApproval($drawing, $approver, 'Approve Turbo Blueprint');

        // Reviewer opens approval ticket
        $response = $this->actingAs($approver)->get(route('approvals.show', $approval));

        $response->assertStatus(200);
        $response->assertSee('DRW-TURBO-100');
        $response->assertSee('Turbo Housing Casting Blueprint');
        $response->assertSee('REV-PREV-01');
        $response->assertSee('Download Blueprint File');
    }
}
