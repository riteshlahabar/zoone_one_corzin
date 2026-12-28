<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Booking\AnswerBookingProposalAction;
use App\Actions\Booking\CancelBookingAction;
use App\Actions\Booking\ProposeBookingChangeAction;
use App\Actions\Payment\ConfirmCheckoutPaymentAction;
use App\Actions\Payment\StartCheckoutPaymentAction;
use App\Booking\BookingMoneyAudit;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\ServiceLocation;
use App\Models\Booking;
use App\Models\Payment;
use App\Payment\Data\GatewayCallback;
use App\Payment\Gateways\SimulatedGateway;
use App\Repositories\Contracts\CommissionLedgerRepositoryContract;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Booking\Concerns\AgreesAPrice;
use Tests\Smoke\Booking\Concerns\BooksSeveralServices;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Booking\Concerns\PaysForBookingsOnline;
use Tests\Smoke\Booking\Concerns\SetsBookingRules;
use Tests\Smoke\Concerns\MakesCoupons;
use Tests\TestCase;

/**
 * Several services of one shop in one booking: prices add up, the visit fee
 * is charged once, the coupon covers all of them, and each service pays the
 * commission of its own category.
 *
 *   php artisan test --filter=SeveralServicesMoneySmokeTest
 */
final class SeveralServicesMoneySmokeTest extends TestCase
{
    use AgreesAPrice;
    use BooksSeveralServices;
    use BuildsAServiceProvider;
    use MakesCoupons;
    use PaysForBookingsOnline;
    use RefreshDatabase;
    use SetsBookingRules;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildServiceProvider('several-money');
        $this->buildSofaCleaning();
    }

    public function test_one_service_is_stored_as_before(): void
    {
        $booking = $this->bookTogether([]);

        $this->assertFalse($booking->hasSeveralServices());
        $this->assertSame(['Deep Home Cleaning', 'Basic'], [$booking->service_name, $booking->package_name]);
        // ₹1,499 + ₹49 visit fee; 10% of the price.
        $this->assertSame([154800, 14990, 139810], $this->money3($booking));
        $this->assertSame(1000, (int) $booking->commission_rate_bps);
        $this->assertNotNull($booking->commission_slab_id);
    }

    public function test_prices_add_up_and_the_highest_visit_fee_is_charged_once(): void
    {
        $booking = $this->bookTogether([$this->withSofa()])->refresh();

        $this->assertSame('Deep Home Cleaning + Sofa Cleaning', $booking->service_name);
        $this->assertSame('Basic + Small', $booking->package_name);
        $this->assertSame([179900, 9900], [(int) $booking->price_paise, (int) $booking->visit_fee_paise]);
        // 10% of ₹1,499, and 20% of ₹300 + ₹5.
        $this->assertSame([189800, 14990 + 6500, 189800 - 21490], $this->money3($booking));
        $this->assertSame([[1, 149900, 1000, 14990], [2, 30000, 2000, 6500]], $booking->services
            ->map(fn ($s): array => [(int) $s->position, $s->price_paise, $s->commission_rate_bps, $s->commission_paise])->all());

        $atShop = $this->bookTogether([$this->withSofa($this->large)], '13:00', at: ServiceLocation::AtProvider);
        $this->assertSame([0, 209900], [(int) $atShop->visit_fee_paise, (int) $atShop->total_paise]);
    }

    public function test_a_coupon_covers_the_combined_price(): void
    {
        // The minimum is reached only by the two together.
        $this->makeCoupon(['min_order_rupees' => '1700']);
        $booking = $this->bookTogether([$this->withSofa()], coupon: 'SAVE10')->refresh();

        $this->assertSame(10000, (int) $booking->discount_paise);
        $this->assertSame([8332, 1668], $booking->services->pluck('discount_paise')->all());
        // 10% of ₹1,415.68, and 20% of ₹283.32 + ₹5.
        $this->assertSame([179800, 14157 + 6166, 179800 - 20323], $this->money3($booking));
    }

    public function test_an_agreed_new_price_is_shared_over_the_services(): void
    {
        $booking = $this->bookTogether([$this->withSofa()]);
        $proposed = app(ProposeBookingChangeAction::class)->handle($booking, null, Money::fromPaise(100001), null);
        $agreed = app(AnswerBookingProposalAction::class)->accept($proposed);

        $shares = $agreed->services->pluck('price_paise')->all();
        $this->assertSame([83324, 16677], $shares);
        $this->assertSame(100001, array_sum($shares));
        $commission = 8332 + 3335 + 500;
        $this->assertSame([109901, $commission, 109901 - $commission], $this->money3($agreed));
        $this->assertSame($commission, (int) $agreed->services->sum('commission_paise'));
        $this->assertCount(0, app(BookingMoneyAudit::class)->findings());
    }

    public function test_each_category_earns_its_own_part(): void
    {
        $this->confirmAndComplete($this->bookTogether([$this->withSofa()]));

        $rows = app(CommissionLedgerRepositoryContract::class)->earnedPerCategory()->get()->keyBy('root_id');
        $this->assertCount(2, $rows);
        $this->assertEquals([1, 1499, 149.9], $this->categoryRow($rows[$this->marketplaceCategory->id]));
        $this->assertEquals([1, 300, 65], $this->categoryRow($rows[$this->upholstery->parent_id]));
    }

    public function test_one_online_payment_for_all_and_a_cancel_refunds_all_of_it(): void
    {
        $this->useSimulatedGateway();
        $booking = $this->bookTogether([$this->withSofa()], online: true);
        $this->assertSame(BookingStatus::PendingPayment, $booking->status);

        $orderId = (string) app(StartCheckoutPaymentAction::class)->forBooking($booking)->first()->gateway_order_id;
        $paid = SimulatedGateway::paymentFor($orderId);
        app(ConfirmCheckoutPaymentAction::class)->fromCheckout(new GatewayCallback($orderId, $paid['payment_id'], $paid['signature']));
        $this->assertSame(BookingStatus::AwaitingProvider, $booking->refresh()->status);
        $this->assertSame(189800, (int) Payment::query()->sole()->amount_paise);

        app(CancelBookingAction::class)->handle($booking, 'Plans changed');
        $this->assertSame(BookingStatus::Cancelled, $booking->refresh()->status);
        $this->assertSame(PaymentStatus::Refunded, Payment::query()->sole()->status);
        $this->assertSame(1, Booking::query()->count());
    }

    /** @return array{0: int, 1: float, 2: float} */
    private function categoryRow(object $row): array
    {
        return [(int) $row->bookings_count, round((float) $row->sales, 2), round((float) $row->commission, 2)];
    }
}
