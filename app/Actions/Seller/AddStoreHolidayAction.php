<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Models\Seller;
use App\Models\SellerHoliday;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * A seller marking one IST calendar date as closed all day. Re-adding a date
 * already on the list updates its note rather than duplicating it. Past
 * dates are refused here as well as on the screen.
 */
final class AddStoreHolidayAction
{
    public function handle(Seller $seller, CarbonImmutable $date, ?string $note): SellerHoliday
    {
        if ($date->format('Y-m-d') < IstDate::today()->format('Y-m-d')) {
            throw new InvalidArgumentException('A holiday cannot be in the past.');
        }

        $note = trim((string) $note);

        $holiday = SellerHoliday::query()
            ->where('seller_id', $seller->getKey())
            ->whereDate('closed_on', $date->format('Y-m-d'))
            ->first()
            ?? new SellerHoliday(['seller_id' => $seller->getKey(), 'closed_on' => $date->format('Y-m-d')]);

        $holiday->note = $note === '' ? null : mb_substr($note, 0, 100);
        $holiday->save();

        return $holiday;
    }
}
