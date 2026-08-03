<?php

$dir = __DIR__ . '/app/Models';
if (!is_dir($dir)) mkdir($dir, 0777, true);

$models = [
    'Role' => [
        'traits' => ['HasFactory'],
        'properties' => ['name', 'display_name', 'description'],
        'methods' => [
            'users' => ['BelongsToMany', 'User::class']
        ],
        'softDeletes' => false,
        'auditable' => false,
        'hasApprovals' => false
    ],
    'Supplier' => [
        'traits' => ['HasFactory', 'SoftDeletes', 'Auditable'],
        'properties' => ['name', 'code', 'email', 'phone', 'address', 'status'],
        'methods' => [
            'parts' => ['HasMany', 'Part::class'],
            'ppapPackages' => ['HasMany', 'PpapPackage::class']
        ],
        'softDeletes' => true,
        'auditable' => true,
        'hasApprovals' => false
    ],
    'Part' => [
        'traits' => ['HasFactory', 'SoftDeletes', 'Auditable', 'HasApprovals'],
        'properties' => ['number', 'name', 'revision', 'owner_id', 'supplier_id', 'status'],
        'methods' => [
            'owner' => ['BelongsTo', 'User::class'],
            'supplier' => ['BelongsTo', 'Supplier::class'],
            'drawings' => ['HasMany', 'Drawing::class'],
            'dfmeas' => ['HasMany', 'Dfmea::class'],
            'pfmeas' => ['HasMany', 'Pfmea::class'],
            'processFlows' => ['HasMany', 'ProcessFlow::class'],
            'controlPlans' => ['HasMany', 'ControlPlan::class'],
            'workInstructions' => ['HasMany', 'WorkInstruction::class'],
            'ppapPackages' => ['HasMany', 'PpapPackage::class'],
            'characteristics' => ['HasMany', 'Characteristic::class'],
            'changeRequests' => ['HasMany', 'ChangeRequest::class']
        ],
        'softDeletes' => true,
        'auditable' => true,
        'hasApprovals' => true
    ],
    'Drawing' => [
        'traits' => ['HasFactory', 'SoftDeletes', 'Auditable'],
        'properties' => ['number', 'title', 'part_id', 'owner_id', 'status'],
        'methods' => [
            'part' => ['BelongsTo', 'Part::class'],
            'owner' => ['BelongsTo', 'User::class'],
            'revisions' => ['HasMany', 'DrawingRevision::class']
        ],
        'softDeletes' => true,
        'auditable' => true,
        'hasApprovals' => false
    ],
    'DrawingRevision' => [
        'traits' => ['HasFactory', 'SoftDeletes', 'Auditable', 'HasApprovals'],
        'properties' => ['drawing_id', 'revision_number', 'file_path', 'uploaded_by', 'status'],
        'methods' => [
            'drawing' => ['BelongsTo', 'Drawing::class'],
            'uploadedBy' => ['BelongsTo', 'User::class', 'uploaded_by'],
            'characteristics' => ['HasMany', 'Characteristic::class']
        ],
        'softDeletes' => true,
        'auditable' => true,
        'hasApprovals' => true
    ],
    'Characteristic' => [
        'traits' => ['HasFactory', 'SoftDeletes', 'Auditable'],
        'properties' => ['part_id', 'drawing_revision_id', 'number', 'type', 'specification', 'tolerance', 'is_critical'],
        'methods' => [
            'part' => ['BelongsTo', 'Part::class'],
            'drawingRevision' => ['BelongsTo', 'DrawingRevision::class']
        ],
        'softDeletes' => true,
        'auditable' => true,
        'hasApprovals' => false,
        'casts' => ['is_critical' => 'boolean']
    ],
    'Dfmea' => [
        'traits' => ['HasFactory', 'SoftDeletes', 'Auditable'],
        'properties' => ['number', 'part_id', 'owner_id', 'status'],
        'methods' => [
            'part' => ['BelongsTo', 'Part::class'],
            'owner' => ['BelongsTo', 'User::class'],
            'revisions' => ['HasMany', 'DfmeaRevision::class']
        ],
        'softDeletes' => true,
        'auditable' => true,
        'hasApprovals' => false
    ],
    'DfmeaRevision' => [
        'traits' => ['HasFactory', 'SoftDeletes', 'Auditable', 'HasApprovals'],
        'properties' => ['dfmea_id', 'revision_number', 'content', 'reviewed_by', 'status'],
        'methods' => [
            'dfmea' => ['BelongsTo', 'Dfmea::class'],
            'reviewedBy' => ['BelongsTo', 'User::class', 'reviewed_by']
        ],
        'softDeletes' => true,
        'auditable' => true,
        'hasApprovals' => true,
        'casts' => ['content' => 'array']
    ],
    'Pfmea' => [
        'traits' => ['HasFactory', 'SoftDeletes', 'Auditable'],
        'properties' => ['number', 'part_id', 'owner_id', 'status'],
        'methods' => [
            'part' => ['BelongsTo', 'Part::class'],
            'owner' => ['BelongsTo', 'User::class'],
            'revisions' => ['HasMany', 'PfmeaRevision::class']
        ],
        'softDeletes' => true,
        'auditable' => true,
        'hasApprovals' => false
    ],
    'PfmeaRevision' => [
        'traits' => ['HasFactory', 'SoftDeletes', 'Auditable', 'HasApprovals'],
        'properties' => ['pfmea_id', 'revision_number', 'content', 'reviewed_by', 'status'],
        'methods' => [
            'pfmea' => ['BelongsTo', 'Pfmea::class'],
            'reviewedBy' => ['BelongsTo', 'User::class', 'reviewed_by']
        ],
        'softDeletes' => true,
        'auditable' => true,
        'hasApprovals' => true,
        'casts' => ['content' => 'array']
    ],
    'ProcessFlow' => [
        'traits' => ['HasFactory', 'SoftDeletes', 'Auditable', 'HasApprovals'],
        'properties' => ['part_id', 'owner_id', 'revision', 'content', 'status'],
        'methods' => [
            'part' => ['BelongsTo', 'Part::class'],
            'owner' => ['BelongsTo', 'User::class']
        ],
        'softDeletes' => true,
        'auditable' => true,
        'hasApprovals' => true,
        'casts' => ['content' => 'array']
    ],
    'ControlPlan' => [
        'traits' => ['HasFactory', 'SoftDeletes', 'Auditable', 'HasApprovals'],
        'properties' => ['part_id', 'owner_id', 'revision', 'content', 'status'],
        'methods' => [
            'part' => ['BelongsTo', 'Part::class'],
            'owner' => ['BelongsTo', 'User::class'],
            'workInstructions' => ['HasMany', 'WorkInstruction::class']
        ],
        'softDeletes' => true,
        'auditable' => true,
        'hasApprovals' => true,
        'casts' => ['content' => 'array']
    ],
    'WorkInstruction' => [
        'traits' => ['HasFactory', 'SoftDeletes', 'Auditable', 'HasApprovals'],
        'properties' => ['part_id', 'control_plan_id', 'owner_id', 'title', 'content', 'locked', 'status'],
        'methods' => [
            'part' => ['BelongsTo', 'Part::class'],
            'controlPlan' => ['BelongsTo', 'ControlPlan::class'],
            'owner' => ['BelongsTo', 'User::class']
        ],
        'softDeletes' => true,
        'auditable' => true,
        'hasApprovals' => true,
        'casts' => ['locked' => 'boolean']
    ],
    'PpapPackage' => [
        'traits' => ['HasFactory', 'SoftDeletes', 'Auditable', 'HasApprovals'],
        'properties' => ['part_id', 'supplier_id', 'owner_id', 'level', 'status'],
        'methods' => [
            'part' => ['BelongsTo', 'Part::class'],
            'supplier' => ['BelongsTo', 'Supplier::class'],
            'owner' => ['BelongsTo', 'User::class'],
            'elements' => ['HasMany', 'PpapElement::class']
        ],
        'softDeletes' => true,
        'auditable' => true,
        'hasApprovals' => true
    ],
    'PpapElement' => [
        'traits' => ['HasFactory', 'SoftDeletes', 'Auditable'],
        'properties' => ['ppap_package_id', 'type', 'reviewer_id', 'status', 'comments'],
        'methods' => [
            'ppapPackage' => ['BelongsTo', 'PpapPackage::class'],
            'reviewer' => ['BelongsTo', 'User::class', 'reviewer_id'],
            'histories' => ['HasMany', 'PpapElementHistory::class']
        ],
        'softDeletes' => true,
        'auditable' => true,
        'hasApprovals' => false
    ],
    'PpapElementHistory' => [
        'traits' => ['HasFactory'],
        'properties' => ['ppap_element_id', 'user_id', 'action', 'comments'],
        'methods' => [
            'ppapElement' => ['BelongsTo', 'PpapElement::class'],
            'user' => ['BelongsTo', 'User::class']
        ],
        'softDeletes' => false,
        'auditable' => false,
        'hasApprovals' => false
    ],
    'Workflow' => [
        'traits' => ['HasFactory', 'Auditable'],
        'properties' => ['name', 'description', 'is_active'],
        'methods' => [
            'steps' => ['HasMany', 'WorkflowStep::class'],
            'instances' => ['HasMany', 'WorkflowInstance::class']
        ],
        'softDeletes' => false,
        'auditable' => true,
        'hasApprovals' => false,
        'casts' => ['is_active' => 'boolean']
    ],
    'WorkflowStep' => [
        'traits' => ['HasFactory'],
        'properties' => ['workflow_id', 'name', 'description', 'order', 'type'],
        'methods' => [
            'workflow' => ['BelongsTo', 'Workflow::class']
        ],
        'softDeletes' => false,
        'auditable' => false,
        'hasApprovals' => false
    ],
    'WorkflowInstance' => [
        'traits' => ['HasFactory'],
        'properties' => ['workflow_id', 'current_step_id', 'started_by', 'status'],
        'methods' => [
            'workflow' => ['BelongsTo', 'Workflow::class'],
            'currentStep' => ['BelongsTo', 'WorkflowStep::class', 'current_step_id'],
            'startedBy' => ['BelongsTo', 'User::class', 'started_by']
        ],
        'softDeletes' => false,
        'auditable' => false,
        'hasApprovals' => false
    ],
    'Approval' => [
        'traits' => ['HasFactory'],
        'properties' => ['approvable_type', 'approvable_id', 'requested_by', 'assigned_to', 'status', 'comments'],
        'methods' => [
            'approvable' => ['MorphTo'],
            'requestedBy' => ['BelongsTo', 'User::class', 'requested_by'],
            'assignedTo' => ['BelongsTo', 'User::class', 'assigned_to'],
            'histories' => ['HasMany', 'ApprovalHistory::class']
        ],
        'softDeletes' => false,
        'auditable' => false,
        'hasApprovals' => false
    ],
    'ApprovalHistory' => [
        'traits' => ['HasFactory'],
        'properties' => ['approval_id', 'user_id', 'action', 'comments'],
        'methods' => [
            'approval' => ['BelongsTo', 'Approval::class'],
            'user' => ['BelongsTo', 'User::class']
        ],
        'softDeletes' => false,
        'auditable' => false,
        'hasApprovals' => false
    ],
    'ChangeRequest' => [
        'traits' => ['HasFactory', 'SoftDeletes', 'Auditable'],
        'properties' => ['initiator_id', 'affected_type', 'affected_id', 'title', 'description', 'status'],
        'methods' => [
            'initiator' => ['BelongsTo', 'User::class', 'initiator_id'],
            'affected' => ['MorphTo'],
            'impacts' => ['HasMany', 'ChangeRequestImpact::class']
        ],
        'softDeletes' => true,
        'auditable' => true,
        'hasApprovals' => false
    ],
    'ChangeRequestImpact' => [
        'traits' => ['HasFactory'],
        'properties' => ['change_request_id', 'department', 'description', 'cost_impact', 'time_impact'],
        'methods' => [
            'changeRequest' => ['BelongsTo', 'ChangeRequest::class']
        ],
        'softDeletes' => false,
        'auditable' => false,
        'hasApprovals' => false
    ],
    'AuditEvent' => [
        'traits' => ['HasFactory'], // No SoftDeletes, No Auditable
        'properties' => ['user_id', 'user_name', 'action', 'entity_type', 'entity_id', 'revision', 'metadata', 'ip_address'],
        'methods' => [
            'user' => ['BelongsTo', 'User::class']
        ],
        'softDeletes' => false,
        'auditable' => false,
        'hasApprovals' => false,
        'casts' => ['metadata' => 'array'],
        'consts' => ['UPDATED_AT' => 'null']
    ],
    'FileAttachment' => [
        'traits' => ['HasFactory'],
        'properties' => ['fileable_type', 'fileable_id', 'uploaded_by', 'file_name', 'file_path', 'mime_type', 'size'],
        'methods' => [
            'fileable' => ['MorphTo'],
            'uploadedBy' => ['BelongsTo', 'User::class', 'uploaded_by']
        ],
        'softDeletes' => false,
        'auditable' => false,
        'hasApprovals' => false
    ]
];

foreach ($models as $name => $def) {
    $uses = ["use Illuminate\Database\Eloquent\Factories\HasFactory;", "use Illuminate\Database\Eloquent\Model;"];
    if ($def['softDeletes']) $uses[] = "use Illuminate\Database\Eloquent\SoftDeletes;";
    if ($def['auditable']) $uses[] = "use App\Traits\Auditable;";
    if ($def['hasApprovals']) $uses[] = "use App\Traits\HasApprovals;";
    
    foreach ($def['methods'] as $method => $relInfo) {
        $relType = $relInfo[0];
        $uses[] = "use Illuminate\Database\Eloquent\Relations\\$relType;";
    }

    $uses = array_unique($uses);
    sort($uses);
    $useStmts = implode("\n", $uses);
    
    $traits = implode(", ", $def['traits']);
    $fillableStr = implode("',\n        '", $def['properties']);
    if ($fillableStr) {
        $fillableStr = "'$fillableStr'";
    }

    $castsStr = "";
    if (isset($def['casts'])) {
        $c = [];
        foreach ($def['casts'] as $k => $v) {
            $c[] = "'$k' => '$v'";
        }
        $ci = implode(",\n            ", $c);
        $castsStr = "
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            $ci,
        ];
    }
";
    }

    $methodsStr = "";
    
    // Group relationships
    $grouped = [];
    foreach ($def['methods'] as $mName => $mInfo) {
        $grouped[$mInfo[0]][$mName] = $mInfo;
    }
    
    foreach ($grouped as $type => $rels) {
        foreach ($rels as $mName => $mInfo) {
            $relClass = $mInfo[1] ?? '';
            $fk = isset($mInfo[2]) ? ", '{$mInfo[2]}'" : '';
            if ($type === 'MorphTo') {
                $methodsStr .= "
    /**
     * Get the $mName relation.
     */
    public function $mName(): MorphTo
    {
        return \$this->morphTo();
    }
";
            } else {
                $methodsStr .= "
    /**
     * Get the $mName relation.
     */
    public function $mName(): $type
    {
        return \$this->" . lcfirst($type) . "($relClass$fk);
    }
";
            }
        }
    }

    $constsStr = "";
    if (isset($def['consts'])) {
        foreach ($def['consts'] as $k => $v) {
            $constsStr .= "    public const $k = $v;\n\n";
        }
    }

    $code = "<?php

namespace App\Models;

$useStmts

/**
 * Class $name
 */
class $name extends Model
{
    use $traits;

$constsStr    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected \$fillable = [
        $fillableStr
    ];
$castsStr$methodsStr}
";

    file_put_contents("$dir/$name.php", $code);
}
echo "Models generated.\n";
