<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Slots are made from a calendar (19-12-2026): for real dates, or repeating
 * every week inside optional dates. Rows from before keep working: with no
 * slot_date and no bounds they repeat every week without an end.
 *
 * - slot_date: the one IST date this slot is for. Null = repeats on `weekday`.
 * - starts_on / ends_on: first and last date of a repeating slot, both included.
 * - replaces_slot_id: this dated row stands in for that repeating slot on its
 *   date; with is_removed it only hides it there.
 *
 * The old unique key cannot hold (one weekday and time may have many dates);
 * the slot actions refuse duplicates under a lock on the seller row.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('provider_slots', function (Blueprint $table): void {
            $table->date('slot_date')->nullable()->after('weekday');
            $table->date('starts_on')->nullable()->after('slot_date');
            $table->date('ends_on')->nullable()->after('starts_on');
            $table->boolean('is_active')->default(true)->after('capacity');
            $table->boolean('is_removed')->default(false)->after('is_active');
            $table->foreignId('replaces_slot_id')->nullable()->after('is_removed')
                ->constrained('provider_slots')->cascadeOnDelete();
            // Before the unique key goes: MySQL needs an index for seller_id at all times.
            $table->index(['seller_id', 'slot_date'], 'provider_slots_date_index');
            $table->index(['seller_id', 'weekday'], 'provider_slots_weekday_index');
        });
        Schema::table('provider_slots', function (Blueprint $table): void {
            $table->dropUnique('provider_slots_unique');
        });
    }

    public function down(): void
    {
        // Checked before anything is touched: the old table knows weekly slots only.
        $lost = DB::table('provider_slots')
            ->where(fn ($q) => $q->whereNotNull('slot_date')->orWhereNotNull('starts_on')
                ->orWhereNotNull('ends_on')->orWhere('is_active', false))
            ->count();

        if ($lost > 0) {
            throw new RuntimeException("{$lost} slot(s) have dates or are switched off. Rolling back would lose that, so nothing was changed.");
        }

        Schema::table('provider_slots', function (Blueprint $table): void {
            $table->unique(['seller_id', 'weekday', 'starts_at'], 'provider_slots_unique');
        });
        Schema::table('provider_slots', function (Blueprint $table): void {
            $table->dropForeign(['replaces_slot_id']);
        });
        Schema::table('provider_slots', function (Blueprint $table): void {
            $table->dropIndex('provider_slots_date_index');
            $table->dropIndex('provider_slots_weekday_index');
            $table->dropColumn(['slot_date', 'starts_on', 'ends_on', 'is_active', 'is_removed', 'replaces_slot_id']);
        });
    }
};
