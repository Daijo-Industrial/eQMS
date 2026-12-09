<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drawing_revisions', function (Blueprint $table) {
            $table->char('sha256', 64)->nullable()->after('file_size');
            $table->string('mime_type')->nullable()->after('sha256');
        });

        Schema::table('ppap_element_files', function (Blueprint $table) {
            $table->string('mime_type')->nullable()->after('sha256');
            $table->boolean('is_superseded')->default(false)->after('version');
        });
    }

    public function down(): void
    {
        Schema::table('ppap_element_files', function (Blueprint $table) {
            $table->dropColumn(['mime_type', 'is_superseded']);
        });

        Schema::table('drawing_revisions', function (Blueprint $table) {
            $table->dropColumn(['sha256', 'mime_type']);
        });
    }
};
