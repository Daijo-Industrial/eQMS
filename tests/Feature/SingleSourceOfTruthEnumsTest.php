<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Part;
use App\Models\Drawing;
use App\Models\ChangeRequest;
use App\Models\Dfmea;
use App\Models\Pfmea;
use App\Models\ProcessFlow;
use App\Models\ControlPlan;
use App\Models\WorkInstruction;
use App\Models\PpapPackage;
use App\Models\PpapElement;
use App\Models\Approval;
use App\Enums\PartStatus;
use App\Enums\DocumentStatus;
use App\Enums\ChangeRequestStatus;
use App\Enums\PpapStatus;
use App\Enums\PpapElementStatus;
use App\Enums\ApprovalStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SingleSourceOfTruthEnumsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_enum_cases_have_valid_labels_and_badge_types()
    {
        $enumClasses = [
            PartStatus::class,
            DocumentStatus::class,
            ChangeRequestStatus::class,
            PpapStatus::class,
            PpapElementStatus::class,
            ApprovalStatus::class,
        ];

        foreach ($enumClasses as $enumClass) {
            foreach ($enumClass::cases() as $case) {
                $this->assertIsString($case->label());
                $this->assertNotEmpty($case->label());
                $this->assertContains($case->badgeType(), ['success', 'warning', 'danger', 'info', 'secondary']);
            }
        }
    }

    public function test_models_correctly_cast_status_columns_to_enum_instances()
    {
        $user = User::factory()->create();

        $part = Part::create(['part_number' => 'PRT-ENUM-001', 'name' => 'Enum Part', 'status' => 'active', 'owner_id' => $user->id]);
        $this->assertInstanceOf(PartStatus::class, $part->status);
        $this->assertEquals(PartStatus::ACTIVE, $part->status);
        $this->assertEquals('Active (Production)', $part->status->label());
        $this->assertEquals('success', $part->status->badgeType());

        $drawing = Drawing::create(['drawing_number' => 'DWG-ENUM-001', 'title' => 'Enum Drawing', 'part_id' => $part->id, 'status' => 'review_required', 'owner_id' => $user->id]);
        $this->assertInstanceOf(DocumentStatus::class, $drawing->status);
        $this->assertEquals(DocumentStatus::REVIEW_REQUIRED, $drawing->status);

        $cr = ChangeRequest::create(['initiator_id' => $user->id, 'title' => 'Enum ECR', 'description' => 'Enum ECR Description', 'status' => 'pending']);
        $this->assertInstanceOf(ChangeRequestStatus::class, $cr->status);
        $this->assertEquals(ChangeRequestStatus::PENDING, $cr->status);

        $ppap = PpapPackage::create(['part_id' => $part->id, 'level' => 3, 'status' => 'approved', 'owner_id' => $user->id]);
        $this->assertInstanceOf(PpapStatus::class, $ppap->status);
        $this->assertEquals(PpapStatus::APPROVED, $ppap->status);

        $element = $ppap->elements()->firstOrCreate(['element_type' => 'design_record', 'element_name' => 'Design Record'], ['approval_status' => 'approved']);
        $this->assertInstanceOf(PpapElementStatus::class, $element->approval_status);
        $this->assertEquals(PpapElementStatus::APPROVED, $element->approval_status);
    }
}
