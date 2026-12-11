<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('characteristic_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('characteristic_id')->constrained('characteristics')->cascadeOnDelete();
            $table->string('linkable_type', 120);
            $table->unsignedBigInteger('linkable_id');
            $table->string('role', 40)->default('monitored');
            $table->unsignedInteger('risk_rating')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['linkable_type', 'linkable_id'], 'char_links_linkable_idx');
            $table->unique(['characteristic_id', 'linkable_type', 'linkable_id'], 'char_links_unique');
        });

        foreach (['pfmeas', 'control_plans', 'ppap_packages'] as $tableName) {
            if (Schema::hasTable($tableName)) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    if (! Schema::hasColumn($tableName, 'needs_review')) {
                        $table->boolean('needs_review')->default(false);
                    }
                    if (! Schema::hasColumn($tableName, 'review_reason')) {
                        $table->string('review_reason')->nullable();
                    }
                });
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('characteristic_links');

        foreach (['pfmeas', 'control_plans', 'ppap_packages'] as $tableName) {
            if (Schema::hasTable($tableName)) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    $cols = array_filter(['needs_review', 'review_reason'], fn ($col) => Schema::hasColumn($tableName, $col));
                    if (! empty($cols)) {
                        $table->dropColumn($cols);
                    }
                });
            }
        }
    }
};
