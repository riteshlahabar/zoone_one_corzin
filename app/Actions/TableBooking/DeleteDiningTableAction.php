<?php

declare(strict_types=1);

namespace App\Actions\TableBooking;

use App\Actions\TableBooking\Concerns\ClaimsATable;
use App\Exceptions\DeleteBlockedException;
use App\Models\DiningTable;
use App\Repositories\Contracts\TableBookingRepositoryContract;
use App\Repositories\Contracts\TableWalkInRepositoryContract;
use Illuminate\Support\Facades\DB;

/** Deletes a table nobody is coming to. Past bookings keep its name. */
final class DeleteDiningTableAction
{
    use ClaimsATable;

    public function __construct(
        private readonly TableBookingRepositoryContract $bookings,
        private readonly TableWalkInRepositoryContract $walkIns,
    ) {}

    /** @throws DeleteBlockedException */
    public function handle(DiningTable $table): void
    {
        DB::transaction(function () use ($table): void {
            // The same lock a new booking takes, so none can slip in here.
            $this->lockStore((int) $table->seller_id);
            $upcoming = $this->bookings->upcomingOnTable((int) $table->id)->count();
            $walkIns = $this->walkIns->countOnTable((int) $table->id);
            $inUse = array_filter([
                str('upcoming booking')->plural($upcoming)->value() => $upcoming,
                str('walk-in')->plural($walkIns)->value() => $walkIns,
            ]);

            if ($inUse !== []) {
                throw DeleteBlockedException::because('table', $inUse, 'Switch it off instead.');
            }

            $table->delete();
        });
    }
}
