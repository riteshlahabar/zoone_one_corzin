<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Booking\CancelBookingAction;
use App\Actions\Booking\Data\PlaceBookingData;
use App\Actions\Booking\DeclineBookingAction;
use App\Actions\Booking\PlaceBookingAction;
use App\Enums\ServiceLocation;
use App\Exceptions\BookingBlockedException;
use App\Models\Booking;
use App\Models\CouponRedemption;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Service\Livewire\BookingCheckout;
use Modules\Customer\Service\Support\BookingDraft;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Concerns\MakesCoupons;
use Tests\TestCase;

/**
 * Seller coupons on service bookings: recorded on the amount due, the same
 * rules against the package price, redemptions in coupon_redemptions, and a
 * cancelled or declined booking giving the use back.
 */
final class SellerCouponBookingSmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use MakesCoupons;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildServiceProvider('coupon-booking');
    }

    private function book(?string $code, string $time = '09:00'): Booking
    {
        return app(PlaceBookingAction::class)->handle(new PlaceBookingData(
            customerId: $this->customer->id,
            serviceId: $this->service->id,
            packageId: $this->basic->id,
            location: ServiceLocation::AtCustomer,
            addressId: $this->home->id,
            startsAt: CarbonImmutable::parse(IstDate::today()->addDay()->format('Y-m-d').' '.$time, IstDate::TIMEZONE),
            couponCode: $code,
        ));
    }

    public function test_a_services_coupon_is_recorded_on_the_amount_due(): void
    {
        $coupon = $this->makeCoupon(['code' => 'CLEAN20', 'percent_off' => 20, 'max_discount_rupees' => '200', 'applies_to' => 'services']);

        $booking = $this->book('clean20');

        // ₹1,499 package: 20% = ₹299.80, capped at ₹200. Visit fee ₹49 untouched.
        $this->assertSame(20000, $booking->discount_paise);
        $this->assertSame('CLEAN20', $booking->coupon_code);
        $this->assertSame(149900 + 4900 - 20000, $booking->total_paise);
        $this->assertSame(1, $coupon->refresh()->used_count);
        $this->assertSame(20000, CouponRedemption::query()->where('booking_id', $booking->id)->value('discount_paise'));
    }

    public function test_a_products_only_coupon_and_a_minimum_are_refused_on_the_coupon_field(): void
    {
        $this->makeCoupon(['code' => 'GOODS10', 'applies_to' => 'products']);
        $this->makeCoupon(['code' => 'BIGJOB', 'min_order_rupees' => '2000']);

        foreach (['GOODS10' => 'products only', 'BIGJOB' => 'Minimum order ₹2,000.00'] as $code => $fragment) {
            try {
                $this->book($code);
                $this->fail("{$code} should be refused.");
            } catch (BookingBlockedException $e) {
                $this->assertSame('couponCode', $e->field);
                $this->assertStringContainsString($fragment, $e->getMessage());
            }
        }

        $this->assertSame(0, Booking::query()->count());
    }

    public function test_first_booking_only_and_per_customer_limit(): void
    {
        $this->makeCoupon(['code' => 'FIRSTJOB', 'first_order_only' => true, 'per_customer_limit' => 3]);
        $this->makeCoupon(['code' => 'ONCEONLY']);

        $this->book('ONCEONLY');

        $this->assertCouponRejected(fn () => $this->book('ONCEONLY', '13:00'), 'already used');
        $this->assertCouponRejected(fn () => $this->book('FIRSTJOB', '13:00'), 'first booking');
    }

    public function test_cancel_and_decline_give_the_use_back(): void
    {
        $coupon = $this->makeCoupon(['code' => 'CLEAN20']);

        $first = $this->book('CLEAN20');
        app(DeclineBookingAction::class)->handle($first, 'Fully booked');
        $this->assertSame(0, $coupon->refresh()->used_count);
        $this->assertNotNull(CouponRedemption::query()->where('booking_id', $first->id)->value('released_at'));

        $second = $this->book('CLEAN20', '13:00');
        $this->assertSame(1, $coupon->refresh()->used_count);
        app(CancelBookingAction::class)->handle($second, 'Plans changed');
        $this->assertSame(0, $coupon->refresh()->used_count);
    }

    public function test_the_review_screen_applies_a_code_and_shows_the_discount(): void
    {
        $this->makeCoupon(['code' => 'CLEAN20', 'percent_off' => 20, 'max_discount_rupees' => '200']);

        $this->actingAs($this->customer);
        app(BookingDraft::class)->merge($this->service->id, [
            'package_id' => $this->basic->id,
            'location' => ServiceLocation::AtCustomer->value,
            'address_id' => $this->home->id,
            'starts_at' => IstDate::today()->addDay()->format('Y-m-d').' 09:00',
        ]);

        Livewire::actingAs($this->customer)->test(BookingCheckout::class, ['id' => $this->service->id])
            ->assertSee('Available offers')
            ->set('couponCode', 'NOPE0000')
            ->call('applyCoupon')
            ->assertHasErrors('couponCode')
            ->assertSee('This code is not valid at')
            ->call('applyOffer', 'CLEAN20')
            ->assertHasNoErrors()
            ->assertSee('You save ₹200.00')
            ->assertSee('₹1,348.00');
    }
}
