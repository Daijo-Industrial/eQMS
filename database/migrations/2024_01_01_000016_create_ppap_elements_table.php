<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ppap_elements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ppap_package_id')->constrained('ppap_packages')->onDelete('cascade');
            $table->string('element_type');
            $table->string('element_name');
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->string('revision')->nullable();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('approval_status')->default('pending');
            $table->text('comments')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ppap_elements');
    }
};
