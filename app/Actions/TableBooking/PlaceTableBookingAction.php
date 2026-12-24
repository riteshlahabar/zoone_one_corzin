<?php

declare(strict_types=1);

namespace App\Actions\TableBooking;

use App\Actions\TableBooking\Concerns\ClaimsATable;
use App\Actions\TableBooking\Data\PlaceTableBookingData;
use App\Booking\StoredTime;
use App\Enums\TableBookingStatus;
use App\Exceptions\TableBookingRefusedException;
use App\Models\TableBooking;
use App\Payment\OnlinePayments;
use App\Repositories\Contracts\TableBookingRepositoryContract;
use App\Support\BookingReference;
use App\Support\Money;
use App\TableBooking\TableBookingCommission;
use App\TableBooking\TableBookingDoor;
use App\TableBooking\TableCalendar;
use App\TableBooking\TableChooser;
use App\TableBooking\TableDish;
use App\TableBooking\TableFoodOrder;
use App\TableBooking\TableSlotOptions;
use Illuminate\Support\Facades\DB;

/**
 * Books the table the customer chose, held while the booking waits for its
 * payment and then for the restaurant to accept it. A table taken, closed or
 * deleted meanwhile is refused; another one is never given instead.
 *
 * Table only: the table's booking charge is paid online; a free table has no
 * payment step and goes straight to the restaurant. Table + food: no charge,
 * the dishes are paid online in full. Every amount is read here. Either is
 * refused in a slot the restaurant did not tick it for.
 */
final class PlaceTableBookingAction
{
    use ClaimsATable;

    public function __construct(
        private readonly TableBookingDoor $door,
        private readonly TableCalendar $calendar,
        private readonly TableChooser $chooser,
        private readonly TableBookingRepositoryContract $bookings,
        private readonly TableFoodOrder $food,
        private readonly TableBookingCommission $commission,
        private readonly OnlinePayments $payments,
    ) {}

    public function handle(PlaceTableBookingData $data): TableBooking
    {
        $store = $this->door->openStore($data->sellerId)
            ?? throw new TableBookingRefusedException('This restaurant is not taking table bookings right now.', 'date');

        if ($data->guests < 1) {
            throw new TableBookingRefusedException('Enter the number of guests.', 'guests');
        }

        $dishes = $data->withFood ? $this->food->pick($data->sellerId, $data->plates, $data->cartItemIds) : [];

        return DB::transaction(function () use ($data, $store, $dishes): TableBooking {
            $this->lockStore($data->sellerId);
            $slot = $this->claimTable($this->calendar, $data->sellerId, $data->startsAt, $data->guests);
            $table = $this->chooser->choose($data->sellerId, $data->tableId, $slot, $data->guests, $data->tableTitle);
            TableSlotOptions::assertOffered($slot, $data->withFood, 'order', TableSlotOptions::CHOOSE_AGAIN);
            $charge = $data->withFood ? 0 : (int) $table->booking_charge_paise;
            $money = $this->commission->forBooking($store, $charge, $dishes);
            $this->assertPayable($money['total_paise']);
            $note = trim((string) $data->note);

            $booking = new TableBooking([
                'reference' => $this->uniqueReference(),
                'customer_id' => $data->customerId,
                'seller_id' => $data->sellerId,
                'dining_table_id' => $table->id,
                'table_name' => $table->name,
                'guests' => $data->guests,
                'starts_at' => StoredTime::of($data->startsAt),
                'ends_at' => StoredTime::of($slot['end']),
                'contact_name' => mb_substr(trim($data->contactName), 0, 80),
                'contact_phone' => $data->contactPhone,
                'note' => $note === '' ? null : mb_substr($note, 0, 300),
            ]);
            $booking->forceFill([
                ...$money,
                'with_food' => $data->withFood,
                // Something to pay: it reaches the restaurant once paid.
                'status' => ($money['total_paise'] > 0 ? TableBookingStatus::PendingPayment : TableBookingStatus::Requested)->value,
            ])->save();

            foreach ($dishes as $dish) {
                $this->addDish($booking, $dish);
            }

            return $booking;
        });
    }

    private function addDish(TableBooking $booking, TableDish $dish): void
    {
        $booking->dishes()->create([
            'item_id' => $dish->item->id,
            'name' => mb_substr($dish->name(), 0, 255),
            'unit_price_paise' => $dish->unitPricePaise(),
            'quantity' => $dish->quantity,
            'line_total_paise' => $dish->lineTotalPaise(),
            'from_cart' => $dish->fromCart,
        ]);
    }

    private function assertPayable(int $totalPaise): void
    {
        if ($totalPaise > 0 && ! $this->payments->canCollect(Money::fromPaise($totalPaise))) {
            throw new TableBookingRefusedException('Online payment is not available right now, so this booking cannot be paid. Please try again later or call the restaurant.', 'payment');
        }
    }

    private function uniqueReference(): string
    {
        do {
            $reference = BookingReference::generate(BookingReference::TABLE_PREFIX);
        } while ($this->bookings->referenceExists($reference));

        return $reference;
    }
}
