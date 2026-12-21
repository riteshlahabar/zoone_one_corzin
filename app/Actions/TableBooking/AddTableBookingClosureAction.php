<?php

declare(strict_types=1);

namespace App\Actions\TableBooking;

use App\Exceptions\TableBookingRefusedException;
use App\Models\TableBookingClosure;
use App\Repositories\Contracts\TableBookingSetupRepositoryContract;
use App\Support\IstDate;
use Carbon\CarbonImmutable;

/** One date without table bookings. Adding it again updates its note. Bookings already made stay. */
final class AddTableBookingClosureAction
{
    public function __construct(private readonly TableBookingSetupRepositoryContract $setup) {}

    public function handle(int $sellerId, CarbonImmutable $day, ?string $note): TableBookingClosure
    {
        if ($day < IstDate::today()) {
            throw new TableBookingRefusedException('A closed date must be today or later.', 'closedOn');
        }

        $note = trim((string) $note);
        $closure = $this->setup->findClosure($sellerId, $day)
            ?? new TableBookingClosure(['seller_id' => $sellerId, 'closed_on' => $day->format('Y-m-d')]);
        $closure->note = $note === '' ? null : mb_substr($note, 0, 100);
        $closure->save();

        return $closure;
    }
}
