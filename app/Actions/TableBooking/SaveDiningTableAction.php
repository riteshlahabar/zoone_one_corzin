<?php

declare(strict_types=1);

namespace App\Actions\TableBooking;

use App\Actions\TableBooking\Concerns\ClaimsATable;
use App\Actions\TableBooking\Data\DiningTableData;
use App\Exceptions\TableBookingRefusedException;
use App\Models\DiningTable;
use App\Repositories\Contracts\DiningTableRepositoryContract;
use App\Repositories\Contracts\TableBookingRepositoryContract;
use Illuminate\Support\Facades\DB;

/** Adds or edits a table of one store. The name is unique in the store. */
final class SaveDiningTableAction
{
    use ClaimsATable;

    public const MAX_SEATS = 50;

    public function __construct(
        private readonly DiningTableRepositoryContract $tables,
        private readonly TableBookingRepositoryContract $bookings,
    ) {}

    public function handle(int $sellerId, DiningTableData $data, ?DiningTable $table = null): DiningTable
    {
        return DB::transaction(function () use ($sellerId, $data, $table): DiningTable {
            $this->lockStore($sellerId);
            $same = $this->tables->findByName($data->name, $sellerId);

            if ($same !== null && (int) $same->id !== (int) $table?->id) {
                throw new TableBookingRefusedException("You already have a table named \"{$same->name}\".", 'name');
            }

            $party = $table === null ? 0 : (int) $this->bookings->upcomingOnTable((int) $table->id)->max('guests');

            if ($data->seats < $party) {
                throw new TableBookingRefusedException("This table is booked for a party of {$party}. Keep at least {$party} seats until then.", 'seats');
            }

            $table ??= new DiningTable(['seller_id' => $sellerId]);
            $table->fill([
                'name' => $data->name, 'seats' => $data->seats, 'area' => $data->area,
                'booking_charge_paise' => max(0, $data->bookingChargePaise), 'is_active' => $data->isActive,
            ])->save();

            return $table;
        });
    }
}
