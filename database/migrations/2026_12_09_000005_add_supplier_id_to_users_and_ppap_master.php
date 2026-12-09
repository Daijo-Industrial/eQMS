<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('supplier_id')->nullable()->after('id')->constrained('suppliers')->onDelete('set null');
        });

        Schema::create('ppap_element_definitions', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('element_number')->unique();
            $table->string('element_key')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('default_required')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedTinyInteger('sort_order');
            $table->timestamps();
        });

        $elements = [
            'Design Records',
            'Engineering Change Documents',
            'Customer Engineering Approval',
            'Design Failure Mode and Effects Analysis (DFMEA)',
            'Process Flow Diagram',
            'Process Failure Mode and Effects Analysis (PFMEA)',
            'Control Plan',
            'Measurement System Analysis (MSA) Studies',
            'Dimensional Results',
            'Records of Material / Performance Test Results',
            'Initial Process Studies (Capability Studies)',
            'Qualified Laboratory Documentation',
            'Appearance Approval Report (AAR)',
            'Sample Production Parts',
            'Master Sample',
            'Checking Aids',
            'Customer Specific Requirements',
            'Part Submission Warrant (PSW)',
        ];

        foreach ($elements as $i => $name) {
            $num = $i + 1;
            DB::table('ppap_element_definitions')->insert([
                'element_number' => $num,
                'element_key' => 'element_'.$num,
                'name' => $name,
                'default_required' => true,
                'is_active' => true,
                'sort_order' => $num,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('ppap_packages', function (Blueprint $table) {
            $table->foreignId('part_revision_id')->nullable()->after('part_id')->constrained('part_revisions')->onDelete('set null');
            $table->foreignId('supplier_id')->nullable()->after('part_revision_id')->constrained('suppliers')->onDelete('set null');
            $table->string('submission_reason')->nullable()->after('level');
        });
    }

    public function down(): void
    {
        Schema::table('ppap_packages', function (Blueprint $table) {
            $table->dropForeign(['part_revision_id']);
            $table->dropForeign(['supplier_id']);
            $table->dropColumn(['part_revision_id', 'supplier_id', 'submission_reason']);
        });

        Schema::dropIfExists('ppap_element_definitions');

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['supplier_id']);
            $table->dropColumn('supplier_id');
        });
    }
};
