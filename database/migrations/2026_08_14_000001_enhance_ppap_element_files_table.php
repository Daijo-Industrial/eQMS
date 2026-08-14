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
        Schema::table('ppap_element_files', function (Blueprint $table) {
            $table->string('approval_status', 30)->default('pending')->after('document_tag');
            $table->text('audit_remarks')->nullable()->after('approval_status');
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->onDelete('set null')->after('uploaded_by');
            $table->timestamp('reviewed_at')->nullable()->after('reviewer_id');
            $table->char('sha256', 64)->nullable()->after('file_size');
            $table->unsignedInteger('version')->default(1)->after('sha256');
            $table->boolean('is_active')->default(true)->after('version');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ppap_element_files', function (Blueprint $table) {
            $table->dropForeign(['reviewer_id']);
            $table->dropColumn([
                'approval_status',
                'audit_remarks',
                'reviewer_id',
                'reviewed_at',
                'sha256',
                'version',
                'is_active',
            ]);
        });
    }
};
