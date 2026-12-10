<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Coupon\ApplyCouponAction;
use App\Actions\Order\Data\PlaceOrderData;
use App\Actions\Order\PlaceOrderAction;
use App\Coupon\CouponDiscount;
use App\Coupon\DiscountAllocator;
use App\Models\Item;
use App\Support\IstDate;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\MakesCoupons;
use Tests\TestCase;

/**
 * Seller coupons: every rule a code must pass on a basket, each with its own
 * message, plus the discount and allocation arithmetic.
 */
final class SellerCouponRulesSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use MakesCoupons;
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('coupon-rules');
        $this->item = $this->makePublishedItem(price: '200');
    }

    public function test_a_valid_code_is_applied_to_the_basket(): void
    {
        $coupon = $this->makeCoupon();
        $cart = $this->addToBasket($this->item, 2);

        app(ApplyCouponAction::class)->handle($cart, 'save10');

        $this->assertSame((int) $coupon->id, (int) $cart->refresh()->coupon_id);
    }

    public function test_an_unknown_code_is_not_valid_here(): void
    {
        $this->makeCoupon();
        $cart = $this->addToBasket($this->item);

        $this->assertCouponRejected(fn () => app(ApplyCouponAction::class)->handle($cart, 'NOPE1234'), 'not valid at');
    }

    public function test_store_a_code_cannot_be_used_on_store_b(): void
    {
        $rival = $this->makeRivalStore('coupon-rules');
        $this->makeCoupon(['code' => 'RIVAL50'], (int) $rival->id);
        $cart = $this->addToBasket($this->item);

        $this->assertCouponRejected(fn () => app(ApplyCouponAction::class)->handle($cart, 'RIVAL50'), 'not valid at');
        $this->assertNull($cart->refresh()->coupon_id);
    }

    public function test_inactive_not_started_and_expired_each_say_so(): void
    {
        $cart = $this->addToBasket($this->item);
        $apply = fn (string $code) => fn () => app(ApplyCouponAction::class)->handle($cart, $code);

        $this->makeCoupon(['code' => 'OFFNOW', 'is_active' => false]);
        $this->makeCoupon(['code' => 'LATER1', 'starts_at' => IstDate::now()->addDay()->format('Y-m-d\TH:i')]);
        $this->makeCoupon([
            'code' => 'GONE01',
            'starts_at' => IstDate::now()->subDays(5)->format('Y-m-d\TH:i'),
            'ends_at' => IstDate::now()->subDay()->format('Y-m-d\TH:i'),
        ]);

        $this->assertCouponRejected($apply('OFFNOW'), 'not active');
        $this->assertCouponRejected($apply('LATER1'), 'starts on');
        $this->assertCouponRejected($apply('GONE01'), 'expired on');
    }

    public function test_the_minimum_order_names_the_shortfall(): void
    {
        $this->makeCoupon(['min_order_rupees' => '500']);
        $cart = $this->addToBasket($this->item);

        $this->assertCouponRejected(
            fn () => app(ApplyCouponAction::class)->handle($cart, 'SAVE10'),
            'Minimum order ₹500.00 for this coupon. Add ₹300.00 more',
        );
    }

    public function test_a_coupon_at_its_total_limit_is_refused(): void
    {
        $coupon = $this->makeCoupon(['usage_limit' => 3]);
        $coupon->forceFill(['used_count' => 3])->save();
        $cart = $this->addToBasket($this->item);

        $this->assertCouponRejected(fn () => app(ApplyCouponAction::class)->handle($cart, 'SAVE10'), 'usage limit');
    }

    public function test_a_used_coupon_and_a_first_order_coupon_are_refused_after_an_order(): void
    {
        $this->makeCoupon();
        $this->makeCoupon(['code' => 'WELCOME1', 'first_order_only' => true, 'per_customer_limit' => 5]);

        $cart = $this->addToBasket($this->item);
        app(ApplyCouponAction::class)->handle($cart, 'SAVE10');
        app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart, $this->makeAddress()));

        $again = $this->addToBasket($this->item);
        $this->assertCouponRejected(fn () => app(ApplyCouponAction::class)->handle($again, 'SAVE10'), 'already used');
        $this->assertCouponRejected(fn () => app(ApplyCouponAction::class)->handle($again, 'WELCOME1'), 'first order');
    }

    public function test_a_services_only_coupon_is_refused_on_a_basket(): void
    {
        $this->makeCoupon(['code' => 'SERVICE1', 'applies_to' => 'services']);
        $cart = $this->addToBasket($this->item);

        $this->assertCouponRejected(fn () => app(ApplyCouponAction::class)->handle($cart, 'SERVICE1'), 'service bookings only');
    }

    public function test_percent_is_capped_and_flat_never_exceeds_the_subtotal(): void
    {
        $percent = $this->makeCoupon(['percent_off' => 50, 'max_discount_rupees' => '30']);
        $flat = $this->makeCoupon(['code' => 'FLAT999', 'type' => 'flat', 'flat_off_rupees' => '999']);

        $this->assertSame(3000, CouponDiscount::on($percent, Money::fromRupees('400'))->toPaise());
        $this->assertSame(1000, CouponDiscount::on($percent, Money::fromRupees('20'))->toPaise());
        $this->assertSame(20000, CouponDiscount::on($flat, Money::fromRupees('200'))->toPaise());
    }

    public function test_allocation_always_sums_and_never_exceeds_a_line(): void
    {
        $this->assertSame([333, 333, 334], DiscountAllocator::allocate(1000, [1000, 1000, 1000]));
        $this->assertSame([4000, 1500], DiscountAllocator::allocate(5500, [40000, 15000]));

        foreach ([[2999, [1, 1, 2999]], [3001, [1000, 1000, 1001]], [7, [3, 3, 3]]] as [$discount, $totals]) {
            $shares = DiscountAllocator::allocate($discount, $totals);
            $this->assertSame(min($discount, array_sum($totals)), array_sum($shares));

            foreach ($shares as $i => $share) {
                $this->assertLessThanOrEqual($totals[$i], $share);
                $this->assertGreaterThanOrEqual(0, $share);
            }
        }
    }
}
