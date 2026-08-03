<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('change_requests', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description');
            $table->string('change_type')->default('engineering');
            $table->string('priority')->default('medium');
            $table->string('status')->default('draft');
            $table->foreignId('initiator_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('affected_entity_type')->nullable();
            $table->unsignedBigInteger('affected_entity_id')->nullable();
            $table->text('resolution')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('change_requests');
    }
};
