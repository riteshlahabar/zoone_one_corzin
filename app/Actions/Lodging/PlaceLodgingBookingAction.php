<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Actions\Lodging\Concerns\LocksTheLodge;
use App\Actions\Lodging\Data\PlaceLodgingBookingData;
use App\Enums\LodgingBookingStatus;
use App\Exceptions\LodgingRefusedException;
use App\Lodging\FreeRoomFinder;
use App\Lodging\FreeRoomType;
use App\Lodging\LodgingCommission;
use App\Lodging\LodgingDoor;
use App\Lodging\Stay;
use App\Models\LodgingBooking;
use App\Models\LodgingRoom;
use App\Payment\OnlinePayments;
use App\Repositories\Contracts\LodgingBookingRepositoryContract;
use App\Repositories\Contracts\LodgingRoomRepositoryContract;
use App\Repositories\Contracts\LodgingSettingRepositoryContract;
use App\Support\BookingReference;
use App\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Books rooms of the type the customer chose, held while the booking waits for
 * its payment and then for the lodge to accept it. The lodge's first free rooms
 * by name are given. All the rooms asked for or none: fewer free is refused
 * under the store lock, before any payment. Every amount is read here.
 */
final class PlaceLodgingBookingAction
{
    use LocksTheLodge;

    public function __construct(
        private readonly LodgingDoor $door,
        private readonly FreeRoomFinder $finder,
        private readonly LodgingRoomRepositoryContract $rooms,
        private readonly LodgingSettingRepositoryContract $settings,
        private readonly LodgingBookingRepositoryContract $bookings,
        private readonly LodgingCommission $commission,
        private readonly OnlinePayments $payments,
    ) {}

    /**
     * @return LodgingBooking always PendingPayment: open its payment next, by its reference
     *
     * @throws LodgingRefusedException on `check_in`, `check_out`, `guests`, `rooms` (none, or fewer left than asked: says how many),
     *                                 `room_type` (gone, switched off or full) or `payment` (online payment is off)
     */
    public function handle(PlaceLodgingBookingData $data): LodgingBooking
    {
        $store = $this->door->openStore($data->sellerId) ?? throw $this->notTaking();
        $stay = Stay::of($data->checkIn, $data->checkOut);

        return DB::transaction(function () use ($data, $store, $stay): LodgingBooking {
            $this->lockStore($data->sellerId);
            $terms = $this->settings->forSeller($data->sellerId) ?? throw $this->notTaking();
            $found = $this->finder->ofType($data->sellerId, $data->roomTypeId, $stay, $data->guests, $data->rooms);
            $free = $this->rooms->freeForStay($data->sellerId, $stay)->where('lodging_room_type_id', $data->roomTypeId)->values();

            if ($found === null) {
                throw $this->notFree($free->count());
            }

            $this->assertPayable($found->total());
            $booking = $this->newBooking($data, $found);
            $booking->forceFill([
                ...$this->commission->forStay($store, $found->total()),
                'price_per_night_paise' => $found->type->price_per_night_paise,
                'check_in_time' => $terms->checkInTime,
                'check_out_time' => $terms->checkOutTime,
                'cancel_window_hours' => $terms->cancelWindowHours,
                'status' => LodgingBookingStatus::PendingPayment->value,
            ])->save();
            $this->give($booking, $free->take($data->rooms));

            return $booking;
        });
    }

    private function newBooking(PlaceLodgingBookingData $data, FreeRoomType $found): LodgingBooking
    {
        return new LodgingBooking([
            'reference' => $this->uniqueReference(),
            'customer_id' => $data->customerId,
            'seller_id' => $data->sellerId,
            'lodging_room_type_id' => $found->type->id,
            'room_type_name' => $found->type->name,
            'check_in' => $found->stay->firstDay(),
            'check_out' => $found->stay->lastDay(),
            'guests' => $data->guests,
            'contact_name' => mb_substr(trim($data->contactName), 0, 80),
            'contact_phone' => $data->contactPhone,
        ]);
    }

    /** @param  Collection<int, LodgingRoom>  $rooms */
    private function give(LodgingBooking $booking, Collection $rooms): void
    {
        foreach ($rooms as $room) {
            $booking->rooms()->create(['lodging_room_id' => $room->id, 'room_name' => $room->name]);
        }
    }

    private function notTaking(): LodgingRefusedException
    {
        return new LodgingRefusedException('This lodge is not taking bookings right now.', 'room_type');
    }

    private function notFree(int $left): LodgingRefusedException
    {
        return $left === 0
            ? new LodgingRefusedException('This room is not free for these dates any more. Nothing was paid. Please choose another room or other dates.', 'room_type')
            : new LodgingRefusedException('Only '.$left.' '.str('room')->plural($left).' of this type '.($left === 1 ? 'is' : 'are').' left for these dates. Nothing was paid. Please choose fewer rooms or other dates.', 'rooms');
    }

    private function assertPayable(Money $total): void
    {
        if (! $this->payments->canCollect($total)) {
            throw new LodgingRefusedException('Online payment is not available right now, so this booking cannot be paid. Please try again later or call the lodge.', 'payment');
        }
    }

    private function uniqueReference(): string
    {
        do {
            $reference = BookingReference::generate(BookingReference::LODGING_PREFIX);
        } while ($this->bookings->referenceExists($reference));

        return $reference;
    }
}
