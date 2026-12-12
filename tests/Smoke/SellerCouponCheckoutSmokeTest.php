<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Coupon\ApplyCouponAction;
use App\Actions\Order\AcceptOrderAction;
use App\Actions\Order\CancelOrderAction;
use App\Actions\Order\Data\PlaceOrderData;
use App\Actions\Order\DeliverOrderAction;
use App\Actions\Order\DispatchOrderAction;
use App\Actions\Order\MarkOrderReadyAction;
use App\Actions\Order\PlaceOrderAction;
use App\Actions\Order\RejectOrderAction;
use App\Actions\Order\StartPreparingOrderAction;
use App\Actions\Wallet\RecordOrderDeliveryAction;
use App\Enums\OrderActor;
use App\Enums\UserRole;
use App\Exceptions\CheckoutBlockedException;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\GstRate;
use App\Models\Item;
use App\Models\Order;
use App\Models\PayoutLine;
use App\Models\SellerLedgerEntry;
use App\Models\User;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\MakesCoupons;
use Tests\TestCase;

/**
 * A seller coupon through PlaceOrderAction: allocation, commission and GST on
 * the discounted lines, payout and ledger, the invoice line, usage counting
 * under repeat, and cancel/reject giving the use back.
 */
final class SellerCouponCheckoutSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use MakesCoupons;
    use RefreshDatabase;

    private Item $item;

    private Item $second;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('coupon-checkout');
        $this->item = $this->makePublishedItem(price: '200');
        $this->second = $this->makePublishedItem('Second pack', '150');
    }

    private function placeWith(string $code, ?User $customer = null): Order
    {
        $cart = $this->addToBasket($this->item, 2, $customer);
        $cart = $this->addToBasket($this->second, 1, $customer);
        app(ApplyCouponAction::class)->handle($cart, $code);

        return app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart->refresh(), $this->address($customer)));
    }

    /** @var array<int, Address> */
    private array $addresses = [];

    private function address(?User $customer = null): Address
    {
        $customer ??= $this->customer;

        return $this->addresses[$customer->id] ??= $this->makeAddress([], $customer);
    }

    public function test_the_discount_is_allocated_and_the_money_follows_it(): void
    {
        $this->makeCoupon(['percent_off' => 10, 'max_discount_rupees' => '1000']);
        $order = $this->placeWith('SAVE10');
        $lines = $order->lines->sortBy('id')->values();

        // ₹550 subtotal, 10% = ₹55, split 400:150 with the last line absorbing.
        $this->assertSame(5500, $order->discount_paise);
        $this->assertSame('SAVE10', $order->coupon_code);
        $this->assertSame([4000, 1500], $lines->pluck('discount_paise')->all());
        $this->assertSame(5500, (int) $lines->sum('discount_paise'));

        $expectedCommission = 0;
        foreach ($lines as $line) {
            $net = Money::fromPaise($line->line_total_paise - $line->discount_paise);
            $expected = $this->slab->commissionOn($net)->toPaise();
            $this->assertSame(min($expected, $net->toPaise()), $line->commission_paise, 'Commission is on the discounted line.');
            $this->assertSame($net->toPaise(), $line->taxable_paise + $line->gst_paise);
            $expectedCommission += $line->commission_paise;
        }

        $this->assertSame(55000, $order->items_total_paise);
        $this->assertSame(49500 + 3000, $order->grand_total_paise, 'Items − discount + the ₹30 delivery fee.');
        $this->assertSame($expectedCommission, $order->commission_total_paise);
        $this->assertSame(49500 - $expectedCommission + 3000, $order->seller_payout_paise);
        $this->assertSame(49500, PayoutLine::attributesFromOrder($order)['gross_paise']);
    }

    public function test_gst_taxable_value_is_on_the_discounted_amount(): void
    {
        $this->store->account->forceFill(['gstin' => '27ABCDE1234F1Z5'])->save();
        $this->store->forceFill(['state' => 'Maharashtra'])->save();
        $this->item->forceFill(['gst_rate_id' => GstRate::query()->where('rate_bps', 1800)->value('id')])->save();
        $this->makeCoupon(['type' => 'flat', 'flat_off_rupees' => '118']);

        $cart = $this->addToBasket($this->item, 1);
        app(ApplyCouponAction::class)->handle($cart, 'SAVE10');
        $order = app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart->refresh(), $this->address()));
        $line = $order->lines->first();

        // ₹200 − ₹118 = ₹82 paid; GST 18% inside: 6949 + 1251.
        $this->assertSame(11800, $line->discount_paise);
        $this->assertSame(8200, $line->taxable_paise + $line->gst_paise);
        $this->assertSame(6949, $line->taxable_paise);
        $this->assertSame($line->gst_paise, $order->gst_total_paise);

        $html = view('invoice.gst', [
            'order' => $order->load('lines', 'seller', 'customer'), 'registered' => true, 'interState' => false,
            'taxablePaise' => 6949, 'gstPaise' => 1251, 'cgstPaise' => 626, 'sgstPaise' => 625,
        ])->render();
        $this->assertStringContainsString('Coupon SAVE10', $html);
        $this->assertStringContainsString('- Rs. 118.00', $html);
        $this->assertStringContainsString('Rs. 82.00', $html);
    }

    public function test_delivery_posts_the_discounted_payout_to_the_ledger(): void
    {
        $this->makeCoupon(['percent_off' => 10, 'max_discount_rupees' => '1000']);
        $order = $this->placeWith('SAVE10');

        app(AcceptOrderAction::class)->handle($order, $this->owner);
        app(StartPreparingOrderAction::class)->handle($order->refresh(), $this->owner);
        app(MarkOrderReadyAction::class)->handle($order->refresh(), $this->owner);
        if ($order->refresh()->delivery_type->value !== 'pickup') {
            app(DispatchOrderAction::class)->handle($order, $this->owner);
        }
        app(DeliverOrderAction::class)->handle($order->refresh(), $this->owner);
        app(RecordOrderDeliveryAction::class)->handle($order->refresh());

        $entry = SellerLedgerEntry::query()->where('order_id', $order->id)->first();
        $this->assertNotNull($entry);
        $this->assertSame($order->grand_total_paise - $order->seller_payout_paise, (int) $entry->amount_paise);
        $this->assertSame($order->commission_total_paise, (int) $entry->amount_paise, 'COD: only the commission on the discounted sale is owed.');
    }

    public function test_one_use_per_customer_holds_under_repeat(): void
    {
        $coupon = $this->makeCoupon();
        $this->placeWith('SAVE10');

        $cart = $this->addToBasket($this->item, 1);
        $cart->forceFill(['coupon_id' => $coupon->id])->save();

        try {
            app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart->refresh(), $this->address()));
            $this->fail('A second use should be refused.');
        } catch (CheckoutBlockedException $e) {
            $this->assertStringContainsString('already used', $e->getMessage());
        }

        $this->assertSame(1, Order::query()->count());
        $this->assertSame(1, $coupon->refresh()->used_count);
    }

    public function test_the_total_limit_holds_across_customers(): void
    {
        $coupon = $this->makeCoupon(['usage_limit' => 1, 'per_customer_limit' => 5]);
        $other = User::query()->create([
            'name' => 'Second Buyer', 'email' => 'coupon-second@zooneone.test', 'password' => 'password',
            'role' => UserRole::Customer, 'is_active' => true,
        ]);

        $cart = $this->addToBasket($this->item, 1, $other);
        app(ApplyCouponAction::class)->handle($cart, 'SAVE10');

        $this->placeWith('SAVE10');

        $this->expectException(CheckoutBlockedException::class);
        $this->expectExceptionMessage('usage limit');

        try {
            app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart->refresh(), $this->address($other)));
        } finally {
            $this->assertSame(1, $coupon->refresh()->used_count);
        }
    }

    public function test_checkout_rechecks_a_coupon_that_expired_after_it_was_applied(): void
    {
        $coupon = $this->makeCoupon();
        $cart = $this->addToBasket($this->item, 1);
        app(ApplyCouponAction::class)->handle($cart, 'SAVE10');
        $coupon->forceFill(['ends_at' => now()->subMinute()])->save();

        $this->assertCouponRejected(
            fn () => app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart->refresh(), $this->address())),
            'expired on',
        );
        $this->assertSame(0, Order::query()->count());
    }

    public function test_another_stores_coupon_forced_onto_a_cart_is_ignored(): void
    {
        $rival = $this->makeRivalStore('coupon-checkout');
        $rivalCoupon = $this->makeCoupon(['code' => 'RIVAL50'], (int) $rival->id);
        $cart = $this->addToBasket($this->item, 1);
        $cart->forceFill(['coupon_id' => $rivalCoupon->id])->save();

        $order = app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery(Cart::query()->find($cart->id), $this->address()));

        $this->assertSame(0, $order->discount_paise);
        $this->assertSame(0, Coupon::query()->find($rivalCoupon->id)->used_count);
    }

    public function test_cancel_and_reject_give_the_use_back(): void
    {
        $coupon = $this->makeCoupon(['per_customer_limit' => 1]);

        $order = $this->placeWith('SAVE10');
        $this->assertSame(1, $coupon->refresh()->used_count);
        app(CancelOrderAction::class)->handle($order, OrderActor::Customer, 'Changed my mind', $this->customer);
        $this->assertSame(0, $coupon->refresh()->used_count);
        $this->assertNotNull(CouponRedemption::query()->where('order_id', $order->id)->value('released_at'));

        $second = $this->placeWith('SAVE10');
        $this->assertSame(1, $coupon->refresh()->used_count, 'Freed, so the customer could use it again.');
        app(RejectOrderAction::class)->handle($second, $this->owner, 'Out of stock');
        $this->assertSame(0, $coupon->refresh()->used_count);
        $this->assertSame(5500 > 0, $second->refresh()->discount_paise > 0, 'The order keeps its discount snapshot.');
    }
}
