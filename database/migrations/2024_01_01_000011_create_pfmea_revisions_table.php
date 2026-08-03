<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pfmea_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pfmea_id')->constrained('pfmeas')->onDelete('cascade');
            $table->string('revision');
            $table->json('content')->nullable();
            $table->string('process_step')->nullable();
            $table->integer('severity')->nullable();
            $table->integer('occurrence')->nullable();
            $table->integer('detection')->nullable();
            $table->integer('rpn')->nullable();
            $table->text('recommended_actions')->nullable();
            $table->string('status')->default('draft');
            $table->string('approval_state')->default('pending');
            $table->date('effective_date')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pfmea_revisions');
    }
};
