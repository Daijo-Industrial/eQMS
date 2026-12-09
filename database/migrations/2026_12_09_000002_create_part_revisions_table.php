<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('part_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('part_id')->constrained('parts')->onDelete('cascade');
            $table->string('revision');
            $table->string('state')->default('draft');
            $table->timestamp('effective_at')->nullable();
            $table->foreignId('released_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('superseded_by_id')->nullable()->constrained('part_revisions')->onDelete('set null');
            $table->text('change_summary')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->unique(['part_id', 'revision']);
            $table->index(['part_id', 'state']);
        });

        // Backfill one PartRevision per existing Part
        if (Schema::hasTable('parts')) {
            $parts = DB::table('parts')->whereNull('deleted_at')->get();
            foreach ($parts as $part) {
                $mappedState = match ($part->status) {
                    'active', 'released' => 'released',
                    'pending_approval' => 'in_review',
                    'review_required' => 'review_required',
                    'rejected' => 'rejected',
                    'archived' => 'obsolete',
                    default => 'draft',
                };

                DB::table('part_revisions')->insert([
                    'part_id' => $part->id,
                    'revision' => $part->revision ?? 'A.1',
                    'state' => $mappedState,
                    'effective_at' => $mappedState === 'released' ? ($part->effective_date ?? $part->updated_at ?? now()) : null,
                    'created_by' => $part->owner_id,
                    'created_at' => $part->created_at ?? now(),
                    'updated_at' => $part->updated_at ?? now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('part_revisions');
    }
};
