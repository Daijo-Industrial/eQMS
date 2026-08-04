<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        try {
            if (Schema::hasTable('dfmeas') && !Schema::hasColumn('dfmeas', 'drawing_id')) {
                Schema::table('dfmeas', function (Blueprint $table) {
                    $table->unsignedBigInteger('drawing_id')->nullable()->after('part_id');
                });
            }
        } catch (\Throwable $e) {}

        try {
            if (Schema::hasTable('pfmeas') && !Schema::hasColumn('pfmeas', 'dfmea_id')) {
                Schema::table('pfmeas', function (Blueprint $table) {
                    $table->unsignedBigInteger('dfmea_id')->nullable()->after('part_id');
                });
            }
        } catch (\Throwable $e) {}

        try {
            if (Schema::hasTable('control_plans')) {
                Schema::table('control_plans', function (Blueprint $table) {
                    if (!Schema::hasColumn('control_plans', 'pfmea_id')) {
                        $table->unsignedBigInteger('pfmea_id')->nullable()->after('part_id');
                    }
                    if (!Schema::hasColumn('control_plans', 'process_flow_id')) {
                        $table->unsignedBigInteger('process_flow_id')->nullable()->after('pfmea_id');
                    }
                });
            }
        } catch (\Throwable $e) {}
    }

    public function down(): void
    {
        try {
            if (Schema::hasTable('control_plans')) {
                Schema::table('control_plans', function (Blueprint $table) {
                    if (Schema::hasColumn('control_plans', 'process_flow_id')) {
                        $table->dropColumn('process_flow_id');
                    }
                    if (Schema::hasColumn('control_plans', 'pfmea_id')) {
                        $table->dropColumn('pfmea_id');
                    }
                });
            }
        } catch (\Throwable $e) {}

        try {
            if (Schema::hasTable('pfmeas') && Schema::hasColumn('pfmeas', 'dfmea_id')) {
                Schema::table('pfmeas', function (Blueprint $table) {
                    $table->dropColumn('dfmea_id');
                });
            }
        } catch (\Throwable $e) {}

        try {
            if (Schema::hasTable('dfmeas') && Schema::hasColumn('dfmeas', 'drawing_id')) {
                Schema::table('dfmeas', function (Blueprint $table) {
                    $table->dropColumn('drawing_id');
                });
            }
        } catch (\Throwable $e) {}
    }
};
