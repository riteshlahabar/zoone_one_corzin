<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Exceptions\BookingBlockedException;
use App\Models\ProviderSlot;
use Illuminate\Support\Facades\DB;

/**
 * Replaces a provider's whole weekly template. Existing bookings keep their
 * times: the template only decides what customers can pick from now on.
 */
final class SaveProviderSlotsAction
{
    public const MAX_CAPACITY = 20;

    /**
     * @param  list<array{weekday: int|string, time: string, capacity: int|string}>  $rows
     * @return int how many slots were saved
     */
    public function handle(int $sellerId, array $rows): int
    {
        $clean = [];

        foreach ($rows as $i => $row) {
            $weekday = (int) ($row['weekday'] ?? 0);
            $time = trim((string) ($row['time'] ?? ''));
            $capacity = (int) ($row['capacity'] ?? 0);

            if ($weekday < 1 || $weekday > 7) {
                throw new BookingBlockedException('Choose a day.', "rows.{$i}.weekday");
            }

            if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $time) !== 1) {
                throw new BookingBlockedException('Enter a time like 09:30.', "rows.{$i}.time");
            }

            if ($capacity < 1 || $capacity > self::MAX_CAPACITY) {
                throw new BookingBlockedException('Capacity must be between 1 and '.self::MAX_CAPACITY.'.', "rows.{$i}.capacity");
            }

            // Same day and time twice: keep the last one typed.
            $clean["{$weekday}-{$time}"] = [
                'seller_id' => $sellerId,
                'weekday' => $weekday,
                'starts_at' => $time.':00',
                'capacity' => $capacity,
            ];
        }

        DB::transaction(function () use ($sellerId, $clean): void {
            ProviderSlot::query()->where('seller_id', $sellerId)->delete();

            foreach ($clean as $slot) {
                ProviderSlot::query()->create($slot);
            }
        });

        return count($clean);
    }
}
