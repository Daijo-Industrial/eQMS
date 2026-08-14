<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\ChangeRequest;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('change_requests', function (Blueprint $table) {
            $table->string('cr_number')->nullable()->unique()->after('id');
            $table->string('category_4m')->nullable()->after('change_type'); // material, machine, method, man, other
        });

        // Backfill cr_number for existing records
        $year = date('Y');
        $seq = 1;
        $existing = ChangeRequest::withTrashed()->orderBy('id')->get();
        foreach ($existing as $cr) {
            $crNumber = sprintf('ECR-%s-%04d', $year, $seq++);
            $cr->updateQuietly(['cr_number' => $crNumber]);
        }
    }

    public function down(): void
    {
        Schema::table('change_requests', function (Blueprint $table) {
            $table->dropColumn(['cr_number', 'category_4m']);
        });
    }
};
