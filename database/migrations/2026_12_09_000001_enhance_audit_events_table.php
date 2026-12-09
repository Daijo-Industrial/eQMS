<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_events', function (Blueprint $table) {
            $table->string('previous_state')->nullable()->after('revision');
            $table->string('new_state')->nullable()->after('previous_state');
            $table->uuid('request_id')->nullable()->after('metadata');
            $table->text('user_agent')->nullable()->after('ip_address');

            $table->index('request_id');
        });
    }

    public function down(): void
    {
        Schema::table('audit_events', function (Blueprint $table) {
            $table->dropIndex(['request_id']);
            $table->dropColumn(['previous_state', 'new_state', 'request_id', 'user_agent']);
        });
    }
};
