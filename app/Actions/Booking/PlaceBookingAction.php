<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Booking\Concerns\RecordsBookingEvents;
use App\Actions\Booking\Data\PlaceBookingData;
use App\Booking\SlotCalendar;
use App\Booking\StoredTime;
use App\Coupon\BookingCoupon;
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
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Repositories\Contracts\ServiceRepositoryContract;
use App\Serviceability\ServiceabilityChecker;
use App\Support\BookingReference;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * Turns the customer's choices into a booking awaiting the provider.
 *
 * Every price, name and duration is read from the catalog here and copied
 * onto the row, so a later catalog edit never changes a placed booking. The
 * slot check runs inside the transaction with the provider's row locked, so
 * two customers cannot take the last place in a slot at the same moment.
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
    ) {}

    public function handle(PlaceBookingData $data): Booking
    {
        $package = $this->services->findBookablePackage($data->serviceId, $data->packageId)
            ?? throw new BookingBlockedException('This package can no longer be booked.', 'package');
        /** @var Item $service */
        $service = $package->parent;

        $this->assertLocationOffered($service, $data->location);
        $address = $this->resolveAddress($data, $service);
        $answers = $this->cleanAnswers($service, $data->answers);
        $customer = User::query()->findOrFail($data->customerId);

        $startsAt = StoredTime::of($data->startsAt);
        $max = (int) $package->duration_max_minutes;
        $fee = $data->location === ServiceLocation::AtCustomer ? (int) $service->visit_fee_paise : 0;
        $price = (int) $package->price_paise;
        // Seller coupon on the package price; recorded on the amount due.
        $coupon = $this->bookingCoupon->forBooking($service->seller, $data->couponCode, Money::fromPaise($price), $data->customerId);
        $discount = $coupon?->discount->toPaise() ?? 0;

        return DB::transaction(function () use ($data, $service, $package, $address, $answers, $customer, $startsAt, $max, $fee, $price, $coupon, $discount): Booking {
            // Serialises bookings for this provider for the length of the check.
            DB::table('sellers')->where('id', $service->seller_id)->lockForUpdate()->first();

            if (! $this->calendar->isFree((int) $service->seller_id, $startsAt, $max)) {
                throw new BookingBlockedException('That time was just taken. Please pick another slot.');
            }

            $commission = $this->commission($service, $price - $discount);

            $booking = Booking::query()->create([
                ...$commission,
                'reference' => $this->uniqueReference(),
                'customer_id' => $data->customerId,
                'seller_id' => $service->seller_id,
                'service_item_id' => $service->id,
                'package_item_id' => $package->id,
                'location' => $data->location->value,
                'address_id' => $address?->id,
                'contact_phone' => $address?->contact_phone ?: $customer->phone,
                'address_text' => $address?->summary(),
                'service_pincode' => $address?->pincode,
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->addMinutes($max),
                'service_name' => $service->name,
                'package_name' => $package->name,
                'duration_min_minutes' => $package->duration_min_minutes,
                'duration_max_minutes' => $max,
                'price_paise' => $price,
                'visit_fee_paise' => $fee,
                'total_paise' => $price + $fee - $discount,
                'seller_payout_paise' => $price + $fee - $discount - $commission['commission_paise'],
                'discount_paise' => $discount,
                'coupon_id' => $coupon?->coupon->id,
                'coupon_code' => $coupon?->coupon->code,
                'payment_method' => $data->payOnline ? Booking::PAY_ONLINE : Booking::PAY_AFTER_SERVICE,
                'answers' => $answers,
                'notes' => $this->clean($data->notes),
            ]);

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

    /**
     * Requirements 8.1–8.3: commission on the package price after the coupon,
     * without the visit fee (a travel charge, like delivery). Snapshotted now,
     * earned on completion.
     *
     * @return array<string, int|null>
     */
    private function commission(Item $service, int $basePaise): array
    {
        $category = $service->loadMissing('category')->category;
        $marketplaceId = $category === null ? null : (int) ($category->parent_id ?? $category->id);
        $slab = app(SellerRepositoryContract::class)
            ->commissionWithSource($service->seller, $marketplaceId)['slab'];
        $base = Money::fromPaise(max(0, $basePaise));
        $commission = $slab === null ? 0 : min($slab->commissionOn($base)->toPaise(), $base->toPaise());

        return [
            'commission_slab_id' => $slab?->exists ? (int) $slab->id : null,
            'commission_rate_bps' => (int) ($slab?->rate_bps ?? 0),
            'commission_paise' => $commission,
        ];
    }

    private function assertLocationOffered(Item $service, ServiceLocation $location): void
    {
        $offered = match ($location) {
            ServiceLocation::AtCustomer => (bool) $service->serves_at_customer,
            ServiceLocation::AtProvider => (bool) $service->serves_at_provider,
            ServiceLocation::Online => (bool) $service->serves_online,
        };

        if (! $offered) {
            throw new BookingBlockedException('This provider does not offer that service location.', 'location');
        }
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

    /**
     * Keeps only answers to this category's questions, each one of the
     * offered options, and insists on every required one.
     *
     * @param  array<int, string>  $given
     * @return list<array{label: string, answer: string}>
     */
    private function cleanAnswers(Item $service, array $given): array
    {
        $result = [];

        foreach ($this->services->questionsForCategory((int) $service->category_id) as $question) {
            $answer = trim((string) ($given[$question->id] ?? ''));

            if ($answer === '') {
                if ($question->is_required) {
                    throw new BookingBlockedException("Answer “{$question->label}”.", "answers.{$question->id}");
                }

                continue;
            }

            if (! in_array($answer, $question->optionList(), true)) {
                throw new BookingBlockedException("Pick one of the listed answers for “{$question->label}”.", "answers.{$question->id}");
            }

            $result[] = ['label' => $question->label, 'answer' => $answer];
        }

        return $result;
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
