<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('characteristics') && !Schema::hasColumn('characteristics', 'is_critical')) {
            Schema::table('characteristics', function (Blueprint $table) {
                $table->boolean('is_critical')->default(false)->after('type');
            });
        }

        if (Schema::hasTable('dfmeas') && !Schema::hasColumn('dfmeas', 'number')) {
            Schema::table('dfmeas', function (Blueprint $table) {
                $table->string('number')->nullable()->after('id');
            });
        }

        if (Schema::hasTable('pfmeas') && !Schema::hasColumn('pfmeas', 'number')) {
            Schema::table('pfmeas', function (Blueprint $table) {
                $table->string('number')->nullable()->after('id');
            });
        }

        if (Schema::hasTable('control_plans') && !Schema::hasColumn('control_plans', 'type')) {
            Schema::table('control_plans', function (Blueprint $table) {
                $table->string('type')->default('production')->after('revision');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('characteristics') && Schema::hasColumn('characteristics', 'is_critical')) {
            Schema::table('characteristics', function (Blueprint $table) {
                $table->dropColumn('is_critical');
            });
        }

        if (Schema::hasTable('dfmeas') && Schema::hasColumn('dfmeas', 'number')) {
            Schema::table('dfmeas', function (Blueprint $table) {
                $table->dropColumn('number');
            });
        }

        if (Schema::hasTable('pfmeas') && Schema::hasColumn('pfmeas', 'number')) {
            Schema::table('pfmeas', function (Blueprint $table) {
                $table->dropColumn('number');
            });
        }

        if (Schema::hasTable('control_plans') && Schema::hasColumn('control_plans', 'type')) {
            Schema::table('control_plans', function (Blueprint $table) {
                $table->dropColumn('type');
            });
        }
    }
};
