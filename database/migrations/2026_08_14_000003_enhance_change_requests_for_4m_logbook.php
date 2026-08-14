<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('change_requests', function (Blueprint $table) {
            $table->text('description')->nullable()->change();
            $table->text('before_condition')->nullable()->after('description');
            $table->text('after_condition')->nullable()->after('before_condition');
            $table->string('change_nature')->default('permanent')->after('change_type'); // permanent, temporary
            $table->date('temp_start_date')->nullable()->after('change_nature');
            $table->date('temp_end_date')->nullable()->after('temp_start_date');
            $table->string('temp_lot_quantity')->nullable()->after('temp_end_date'); // e.g. "1,300 PCS"
            $table->foreignId('customer_id')->nullable()->after('affected_entity_id')->constrained('customers')->onDelete('set null');
            $table->string('customer_eo_number')->nullable()->after('customer_id'); // e.g. "EO AM031"
            $table->date('information_date')->nullable()->after('customer_eo_number');
            $table->date('training_date')->nullable()->after('information_date');
            $table->boolean('customer_notified')->default(false)->after('training_date');
            $table->boolean('customer_approval_required')->default(false)->after('customer_notified');
            $table->boolean('customer_approved')->default(false)->after('customer_approval_required');
            $table->string('document_revision')->nullable()->after('customer_approved');
            $table->text('remarks')->nullable()->after('resolution');
        });
    }

    public function down(): void
    {
        Schema::table('change_requests', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->dropColumn([
                'before_condition',
                'after_condition',
                'change_nature',
                'temp_start_date',
                'temp_end_date',
                'temp_lot_quantity',
                'customer_id',
                'customer_eo_number',
                'information_date',
                'training_date',
                'customer_notified',
                'customer_approval_required',
                'customer_approved',
                'document_revision',
                'remarks',
            ]);
        });
    }
};
