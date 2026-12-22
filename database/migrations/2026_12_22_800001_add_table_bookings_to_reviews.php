<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A customer rates the restaurant after a completed table booking (owner,
 * 22-12-2026). It is a shop review (no item), so store_review_key already
 * holds it to one; the unique index on table_booking_id says the same.
 * RESTRICT on reviews like the other parents; the popup row goes with its
 * booking, like review_prompts' other parents.
 *
 * down() removes only the links: the reviews stay as shop reviews of their
 * store, and the prompts that had nothing else to point at are deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table): void {
            $table->foreignId('table_booking_id')->nullable()->after('booking_id')->constrained()->restrictOnDelete();
            $table->unique('table_booking_id', 'reviews_table_booking_unique');
        });

        Schema::table('review_prompts', function (Blueprint $table): void {
            $table->foreignId('table_booking_id')->nullable()->after('booking_id')->unique()->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        DB::table('review_prompts')->whereNotNull('table_booking_id')->delete();

        // The keys go first: MySQL will not drop an index a foreign key uses.
        Schema::table('review_prompts', function (Blueprint $table): void {
            $table->dropForeign(['table_booking_id']);
        });
        Schema::table('review_prompts', function (Blueprint $table): void {
            $table->dropUnique(['table_booking_id']);
            $table->dropColumn('table_booking_id');
        });

        Schema::table('reviews', function (Blueprint $table): void {
            $table->dropForeign(['table_booking_id']);
        });
        Schema::table('reviews', function (Blueprint $table): void {
            $table->dropUnique('reviews_table_booking_unique');
            $table->dropColumn('table_booking_id');
        });
    }
};
