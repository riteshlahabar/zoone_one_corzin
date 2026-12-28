<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Booking\Concerns\RecordsBookingEvents;
use App\Actions\Booking\Data\PlaceBookingData;
use App\Booking\BookingAnswers;
use App\Booking\BookingCommission;
use App\Booking\DayTimes;
use App\Booking\ServiceBundle;
use App\Booking\ServiceBundler;
use App\Booking\SlotCalendar;
use App\Booking\StoredTime;
use App\Coupon\BookingCoupon;
use App\Coupon\CouponQuote;
use App\Enums\BookingActor;
use App\Enums\BookingEventKind;
use App\Enums\BookingStatus;
use App\Enums\ServiceLocation;
use App\Exceptions\BookingBlockedException;
use App\Models\Address;
use App\Models\Booking;
use App\Models\Item;
use App\Models\User;
use App\Repositories\Contracts\AddressRepositoryContract;
use App\Repositories\Contracts\BookingRepositoryContract;
use App\Repositories\Contracts\ServiceRepositoryContract;
use App\Serviceability\ServiceabilityChecker;
use App\Support\BookingReference;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Turns the customer's choices into a booking awaiting the provider: one
 * service, or several of one shop done one after another.
 *
 * Every price, name and duration is read from the catalog here and copied
 * onto the row, so a later catalog edit never changes a placed booking. All
 * of it, and the slot check, runs inside the transaction with the provider's
 * row locked, so two customers cannot take the last place in a slot at the
 * same moment.
 */
final class PlaceBookingAction
{
    use RecordsBookingEvents;

    public function __construct(
        private readonly ServiceRepositoryContract $services,
        private readonly AddressRepositoryContract $addresses,
        private readonly BookingRepositoryContract $bookings,
        private readonly ServiceabilityChecker $serviceability,
        private readonly SlotCalendar $calendar,
        private readonly BookingCoupon $bookingCoupon,
        private readonly BookingCommission $commission,
        private readonly ServiceBundler $bundler,
        private readonly BookingAnswers $answers,
    ) {}

    public function handle(PlaceBookingData $data): Booking
    {
        $sellerId = (int) ($this->services->findPublicService($data->serviceId)?->seller_id
            ?? throw new BookingBlockedException('This package can no longer be booked.', 'package'));

        return DB::transaction(function () use ($data, $sellerId): Booking {
            // Serialises bookings for this provider for the length of the check.
            DB::table('sellers')->where('id', $sellerId)->lockForUpdate()->first();

            $bundle = $this->bundler->bundle($data->serviceId, $data->packageId, $data->others, $data->location);
            $service = $bundle->first()->service;
            $address = $this->resolveAddress($data, $service);
            $answers = $this->answers->clean($bundle, $this->givenAnswers($data));
            // Seller coupon on the price of all the services; recorded on the amount due.
            $coupon = $this->bookingCoupon->forBooking($service->seller, $data->couponCode, $bundle->price(), $data->customerId);
            $startsAt = StoredTime::of($data->startsAt);
            $this->assertFree($sellerId, $startsAt, $bundle);

            $booking = $this->write($data, $bundle, $address, $answers, $startsAt, $coupon);

            // Requirement 7.1: an online booking reaches the provider once paid.
            if ($data->payOnline) {
                $booking->forceFill(['status' => BookingStatus::PendingPayment->value])->save();
            }

            // Locks the coupon and takes one use; over the limit rolls back.
            $this->bookingCoupon->redeem($booking, $coupon);

            $this->record($booking, BookingEventKind::Placed, BookingActor::Customer, null);

            return $booking;
        });
    }

    /** @param list<array{label: string, answer: string}> $answers */
    private function write(PlaceBookingData $data, ServiceBundle $bundle, ?Address $address, array $answers, CarbonImmutable $startsAt, ?CouponQuote $coupon): Booking
    {
        $first = $bundle->first();
        $fee = $bundle->visitFee($data->location)->toPaise();
        $discount = $coupon?->discount->toPaise() ?? 0;
        // Requirement 8.4: snapshotted now, earned on completion.
        $money = $this->commission->forNewBundle($bundle, $fee, $discount);

        $booking = Booking::query()->create([
            ...$money['booking'],
            'reference' => $this->uniqueReference(),
            'customer_id' => $data->customerId,
            'seller_id' => $first->service->seller_id,
            'service_item_id' => $first->service->id,
            'package_item_id' => $first->package->id,
            'location' => $data->location->value,
            'address_id' => $address?->id,
            'contact_phone' => $address?->contact_phone ?: User::query()->findOrFail($data->customerId)->phone,
            'address_text' => $address?->summary(),
            'service_pincode' => $address?->pincode,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->addMinutes($bundle->maxMinutes()),
            'service_name' => $bundle->serviceName(),
            'package_name' => $bundle->packageName(),
            'duration_min_minutes' => $bundle->minMinutes(),
            'duration_max_minutes' => $bundle->maxMinutes(),
            'price_paise' => $bundle->price()->toPaise(),
            'visit_fee_paise' => $fee,
            'discount_paise' => $discount,
            'coupon_id' => $coupon?->coupon->id,
            'coupon_code' => $coupon?->coupon->code,
            'payment_method' => $data->payOnline ? Booking::PAY_ONLINE : Booking::PAY_AFTER_SERVICE,
            'answers' => $answers,
            'notes' => $this->clean($data->notes),
        ]);

        // One row per service, only when there are several.
        foreach ($money['services'] as $i => $line) {
            $bundled = $bundle->services[$i];
            $booking->services()->create([
                ...$line,
                'position' => $i + 1,
                'service_item_id' => $bundled->service->id,
                'package_item_id' => $bundled->package->id,
                'service_name' => $bundled->service->name,
                'package_name' => $bundled->package->name,
                'duration_min_minutes' => $bundled->package->duration_min_minutes,
                'duration_max_minutes' => $bundled->package->duration_max_minutes,
            ]);
        }

        return $booking;
    }

    private function assertFree(int $sellerId, CarbonImmutable $startsAt, ServiceBundle $bundle): void
    {
        if (! $this->calendar->isFree($sellerId, $startsAt, $bundle->maxMinutes())) {
            throw new BookingBlockedException($this->calendar->breakInTheWay($sellerId, $startsAt, $bundle->maxMinutes())
                ?? ($bundle->hasSeveral() ? DayTimes::TOO_SHORT_FOR_ALL : 'That time was just taken. Please pick another slot.'));
        }
    }

    /** @return array<int, array<int, string>> service id => question id => chosen option */
    private function givenAnswers(PlaceBookingData $data): array
    {
        $given = [$data->serviceId => $data->answers];

        foreach ($data->others as $other) {
            $given[$other->serviceId] = $other->answers;
        }

        return $given;
    }

    private function resolveAddress(PlaceBookingData $data, Item $service): ?Address
    {
        if ($data->location !== ServiceLocation::AtCustomer) {
            return null;
        }

        $address = $data->addressId === null
            ? null
            : $this->addresses->findForCustomer($data->addressId, $data->customerId);

        if ($address === null) {
            throw new BookingBlockedException('Choose the address where the service should happen.', 'address');
        }

        if (! $this->serviceability->check($service->seller, $address)) {
            throw new BookingBlockedException('This provider does not serve that address.', 'address');
        }

        return $address;
    }

    private function uniqueReference(): string
    {
        do {
            $reference = BookingReference::generate();
        } while ($this->bookings->referenceExists($reference));

        return $reference;
    }

    private function clean(?string $text): ?string
    {
        $text = trim((string) $text);

        return $text === '' ? null : mb_substr($text, 0, 500);
    }
}
