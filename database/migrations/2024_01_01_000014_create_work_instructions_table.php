<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_instructions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('part_id')->constrained('parts')->onDelete('cascade');
            $table->foreignId('control_plan_id')->nullable()->constrained('control_plans')->onDelete('set null');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('revision')->default('A');
            $table->text('content')->nullable();
            $table->string('file_path')->nullable();
            $table->string('status')->default('draft');
            $table->string('approval_state')->default('pending');
            $table->boolean('locked')->default(false);
            $table->string('locked_reason')->nullable();
            $table->foreignId('owner_id')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_instructions');
    }
};
