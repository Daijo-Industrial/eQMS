<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workflows', function (Blueprint $table) {
            $table->unsignedInteger('version')->default(1)->after('is_active');
            $table->unsignedBigInteger('parent_workflow_id')->nullable()->after('version');
            $table->boolean('is_locked')->default(false)->after('parent_workflow_id');
        });

        Schema::table('workflow_steps', function (Blueprint $table) {
            $table->string('approval_mode')->default('sequential')->after('assignee_role');
            $table->unsignedInteger('required_approvals')->default(1)->after('approval_mode');
        });

        Schema::table('workflow_instances', function (Blueprint $table) {
            $table->unsignedInteger('workflow_definition_version')->default(1)->after('workflow_id');
            $table->string('entity_type')->nullable()->after('started_by');
            $table->unsignedBigInteger('entity_id')->nullable()->after('entity_type');
            $table->index(['entity_type', 'entity_id'], 'idx_wf_instance_entity');
        });

        Schema::table('approvals', function (Blueprint $table) {
            if (! Schema::hasColumn('approvals', 'workflow_instance_id')) {
                $table->foreignId('workflow_instance_id')->nullable()->after('id')->constrained('workflow_instances')->onDelete('set null');
            }
            if (! Schema::hasColumn('approvals', 'step_key')) {
                $table->string('step_key')->nullable()->after('workflow_instance_id');
            }
            if (! Schema::hasColumn('approvals', 'approval_mode')) {
                $table->string('approval_mode')->default('sequential')->after('step_key');
            }
            if (! Schema::hasColumn('approvals', 'decided_at')) {
                $table->timestamp('decided_at')->nullable()->after('status');
            }
        });

        Schema::create('apqp_gate_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('part_revision_id')->constrained('part_revisions')->onDelete('cascade');
            $table->unsignedTinyInteger('gate_number');
            $table->string('gate_name');
            $table->string('status')->default('pending');
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->unique(['part_revision_id', 'gate_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apqp_gate_progress');

        Schema::table('approvals', function (Blueprint $table) {
            $table->dropForeign(['workflow_instance_id']);
            $table->dropColumn(['workflow_instance_id', 'step_key', 'approval_mode', 'decided_at']);
        });

        Schema::table('workflow_instances', function (Blueprint $table) {
            $table->dropIndex('idx_wf_instance_entity');
            $table->dropColumn(['workflow_definition_version', 'entity_type', 'entity_id']);
        });

        Schema::table('workflow_steps', function (Blueprint $table) {
            $table->dropColumn(['approval_mode', 'required_approvals']);
        });

        Schema::table('workflows', function (Blueprint $table) {
            $table->dropColumn(['version', 'parent_workflow_id', 'is_locked']);
        });
    }
};
