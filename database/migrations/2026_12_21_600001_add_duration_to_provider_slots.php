<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * How long a slot lasts. Without it a moved or added slot cannot be checked
 * against its neighbours: after a break or a deleted slot the gap to the next
 * start says nothing about the length, and a lone or last slot has no gap.
 *
 * Rows made by the calendar form get it filled in: one form makes one batch
 * (same seller, same created_at) on a fixed step, so the smallest gap inside
 * a day of the batch is the length. Older weekly rows were typed one by one;
 * they stay null, which reads as "not known".
 */
return new class extends Migration
{
    private const LENGTHS = [15, 30, 45, 60, 90, 120, 180, 240];

    public function up(): void
    {
        Schema::table('provider_slots', function (Blueprint $table): void {
            $table->unsignedSmallInteger('duration_minutes')->nullable()->after('starts_at');
        });

        DB::table('provider_slots')->distinct()->pluck('seller_id')->each(function (int $sellerId): void {
            DB::table('provider_slots')->where('seller_id', $sellerId)
                ->whereNull('replaces_slot_id')
                ->where(fn ($q) => $q->whereNotNull('slot_date')->orWhereNotNull('starts_on'))
                ->orderBy('starts_at')
                ->get(['id', 'weekday', 'slot_date', 'starts_at', 'created_at'])
                ->groupBy('created_at')
                ->each(fn (Collection $batch) => $this->fill($sellerId, $batch));
        });
    }

    public function down(): void
    {
        Schema::table('provider_slots', function (Blueprint $table): void {
            $table->dropColumn('duration_minutes');
        });
    }

    private function fill(int $sellerId, Collection $batch): void
    {
        $length = $batch->groupBy(fn (object $row): string => $row->slot_date ?? 'every '.$row->weekday)
            ->flatMap(fn (Collection $day): Collection => $day->sliding(2)->map(
                fn (Collection $pair): int => $this->minutes($pair->last()->starts_at) - $this->minutes($pair->first()->starts_at),
            ))->min();

        if (! in_array($length, self::LENGTHS, true)) {
            return;
        }

        foreach ($batch->pluck('id')->chunk(500) as $ids) {
            // A date changed on its own keeps the length of the slot it stands in for.
            DB::table('provider_slots')->where('seller_id', $sellerId)
                ->where(fn ($q) => $q->whereIn('id', $ids)->orWhereIn('replaces_slot_id', $ids))
                ->update(['duration_minutes' => $length]);
        }
    }

    private function minutes(string $time): int
    {
        return (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2);
    }
};
