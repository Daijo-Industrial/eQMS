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
        if (Schema::hasTable('ppap_packages') && Schema::hasColumn('ppap_packages', 'supplier_id')) {
            Schema::table('ppap_packages', function (Blueprint $table) {
                $table->dropForeign(['supplier_id']);
                $table->dropColumn('supplier_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('ppap_packages') && !Schema::hasColumn('ppap_packages', 'supplier_id')) {
            Schema::table('ppap_packages', function (Blueprint $table) {
                $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->onDelete('set null');
            });
        }
    }
};
