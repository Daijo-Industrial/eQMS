<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = ['parts', 'process_flows', 'control_plans', 'work_instructions', 'ppap_packages', 'change_requests'];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'effective_date')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->date('effective_date')->nullable()->after('status');
                });
            }
        }

        if (Schema::hasTable('parts') && !Schema::hasColumn('parts', 'revision')) {
            Schema::table('parts', function (Blueprint $table) {
                $table->string('revision')->default('A.1')->after('description');
            });
        }
    }

    public function down(): void
    {
        $tables = ['parts', 'process_flows', 'control_plans', 'work_instructions', 'ppap_packages', 'change_requests'];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'effective_date')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('effective_date');
                });
            }
        }
    }
};
