<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('part_bom_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_part_revision_id')->constrained('part_revisions')->cascadeOnDelete();
            $table->foreignId('child_part_id')->constrained('parts')->cascadeOnDelete();
            $table->foreignId('child_part_revision_id')->nullable()->constrained('part_revisions')->nullOnDelete();
            $table->decimal('quantity', 12, 4)->default(1);
            $table->string('unit', 30)->default('ea');
            $table->string('sourcing_type', 30)->default('purchased');
            $table->boolean('is_ppap_required')->default(true);
            $table->text('ppap_waiver_reason')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['parent_part_revision_id', 'child_part_id'], 'part_bom_unique_parent_child');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('part_bom_items');
    }
};
