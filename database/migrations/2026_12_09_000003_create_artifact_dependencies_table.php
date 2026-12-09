<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artifact_dependencies', function (Blueprint $table) {
            $table->id();
            $table->string('source_entity_type', 64);
            $table->unsignedBigInteger('source_entity_id');
            $table->string('target_entity_type', 64);
            $table->unsignedBigInteger('target_entity_id');
            $table->string('dependency_type', 64)->default('traceability');
            $table->boolean('required')->default(true);
            $table->timestamps();

            $table->unique(
                ['source_entity_type', 'source_entity_id', 'target_entity_type', 'target_entity_id', 'dependency_type'],
                'artifact_dependencies_unique_edge'
            );
            $table->index(['source_entity_type', 'source_entity_id'], 'idx_dep_source');
            $table->index(['target_entity_type', 'target_entity_id'], 'idx_dep_target');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('artifact_dependencies');
    }
};
