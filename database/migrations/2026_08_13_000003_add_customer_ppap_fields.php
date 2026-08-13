<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ppap_packages') && !Schema::hasColumn('ppap_packages', 'submission_level')) {
            Schema::table('ppap_packages', function (Blueprint $table) {
                $table->string('submission_level')->default('level_3')->after('part_id');
            });
        }

        if (Schema::hasTable('ppap_elements') && !Schema::hasColumn('ppap_elements', 'requirement_type')) {
            Schema::table('ppap_elements', function (Blueprint $table) {
                $table->string('requirement_type')->default('submit')->after('approval_status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ppap_packages') && Schema::hasColumn('ppap_packages', 'submission_level')) {
            Schema::table('ppap_packages', function (Blueprint $table) {
                $table->dropColumn('submission_level');
            });
        }

        if (Schema::hasTable('ppap_elements') && Schema::hasColumn('ppap_elements', 'requirement_type')) {
            Schema::table('ppap_elements', function (Blueprint $table) {
                $table->dropColumn('requirement_type');
            });
        }
    }
};
