<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('characteristics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('part_id')->constrained('parts')->onDelete('cascade');
            $table->foreignId('drawing_revision_id')->nullable()->constrained('drawing_revisions')->onDelete('set null');
            $table->string('name');
            $table->string('type'); // 'key' or 'standard'
            $table->string('specification')->nullable();
            $table->string('tolerance')->nullable();
            $table->string('measurement_method')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('characteristics');
    }
};
