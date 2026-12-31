<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Actions\Lodging\Concerns\LocksTheLodge;
use App\Actions\Lodging\Data\PlaceLodgingBookingData;
use App\Coupon\LodgingCoupon;
use App\Enums\LodgingBookingStatus;
use App\Exceptions\LodgingRefusedException;
use App\Lodging\FreeRoomType;
use App\Lodging\LodgingCommission;
use App\Lodging\LodgingDoor;
use App\Lodging\RoomPicker;
use App\Lodging\Stay;
use App\Models\LodgingBooking;
use App\Models\LodgingRoom;
use App\Payment\OnlinePayments;
use App\Repositories\Contracts\LodgingBookingRepositoryContract;
use App\Repositories\Contracts\LodgingSettingRepositoryContract;
use App\Support\BookingReference;
use App\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Books the rooms the customer picked, held while the booking waits for its
 * payment and then for the lodge to accept it. Exactly those rooms or none: one
 * taken meanwhile is refused under the store lock, before any payment, and no
 * other is given in its place. Every amount is read here. A coupon is checked
 * again and its use taken under the same lock; the total, the commission and
 * the lodge's share are what is left after it.
 */
final class PlaceLodgingBookingAction
{
    use LocksTheLodge;

    public function __construct(
        private readonly LodgingDoor $door,
        private readonly RoomPicker $picker,
        private readonly LodgingSettingRepositoryContract $settings,
        private readonly LodgingBookingRepositoryContract $bookings,
        private readonly LodgingCommission $commission,
        private readonly LodgingCoupon $coupon,
        private readonly OnlinePayments $payments,
    ) {}

    /**
     * @return LodgingBooking always PendingPayment: open its payment next, by its reference
     *
     * @throws LodgingRefusedException on `check_out`, `payment` (online payment is off), `coupon_code`, or as RoomPicker::pick()
     */
    public function handle(PlaceLodgingBookingData $data): LodgingBooking
    {
        $store = $this->door->openStore($data->sellerId) ?? throw $this->notTaking();
        $stay = Stay::of($data->checkIn, $data->checkOut);

        return DB::transaction(function () use ($data, $store, $stay): LodgingBooking {
            $this->lockStore($data->sellerId);
            $terms = $this->settings->forSeller($data->sellerId) ?? throw $this->notTaking();
            $picked = $this->picker->pick($data->sellerId, $data->roomTypeId, $stay, $data->guests, $data->rooms, $data->roomIds);
            $found = $picked->found;
            $this->assertPayable($found->total());
            $coupon = $this->coupon->forStay($store, $data->couponId, $found->total(), $data->customerId);
            $booking = $this->newBooking($data, $found);
            $booking->forceFill([
                ...$this->commission->forStay($store, $coupon?->payable($found->total()) ?? $found->total()),
                ...($coupon?->toOrderAttributes() ?? []),
                'discount_paise' => $coupon?->discount->toPaise() ?? 0,
                'price_per_night_paise' => $found->type->price_per_night_paise,
                'check_in_time' => $terms->checkInTime,
                'check_out_time' => $terms->checkOutTime,
                'cancel_window_hours' => $terms->cancelWindowHours,
                'status' => LodgingBookingStatus::PendingPayment->value,
            ])->save();
            $this->give($booking, $picked->rooms);
            $this->coupon->redeem($booking, $coupon);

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
