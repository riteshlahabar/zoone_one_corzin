<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\OrderStatus;
use App\Models\Item;
use App\Support\IstDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Order\Livewire\OrderConfirmation;
use Modules\Customer\Order\Livewire\OrderDetail;
use Modules\Customer\Order\Livewire\OrderTracking;
use Modules\Customer\Shell\SignIn\ReturnAfterSignIn;
use Tests\Smoke\Concerns\DrivesCustomerOrders;
use Tests\TestCase;

/**
 * The customer order screens: history, detail, confirmation and tracking.
 *
 * What this file guards is the rule these four cannot be allowed to break —
 * every order lookup carries the signed-in customer id, so another customer's
 * order id is a 404 and never a receipt — plus the two it inherits from
 * CLAUDE.md: money is paise formatted by Money, and a date is dd/mm/yyyy hh:mm AM/PM
 * in IST. The list behaviour of /orders is in CustomerOrderHistorySmokeTest.
 *
 *   php artisan test --filter=CustomerOrdersSmokeTest
 */
final class CustomerOrdersSmokeTest extends TestCase
{
    use DrivesCustomerOrders;
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-customer-orders');

        $this->item = $this->makePublishedItem(price: '200');
    }

    public function test_every_order_screen_loads(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 2]]);

        $this->actingAs($this->customer);

        foreach ($this->screenUrls($order->id) as $url) {
            $this->get($url)->assertOk();
        }
    }

    /**
     * Driven through the real HTTP stack rather than actingAs(), because the
     * gate's redirect writes the return page to the session — the one thing
     * actingAs() would hide.
     */
    public function test_a_guest_is_sent_to_the_storefront_login(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);

        foreach ($this->screenUrls($order->id) as $url) {
            $this->get($url)->assertRedirect(route('customer.login'));
        }

        $this->assertSame(
            route('customer.order.tracking', ['id' => $order->id]),
            app(ReturnAfterSignIn::class)->take(),
        );
    }

    /** The IDOR check on all three `/orders/{id}` routes. A 404, not a 403. */
    public function test_another_customers_order_is_not_found_on_any_screen(): void
    {
        $theirs = $this->makeStrangersOrder();

        $this->actingAs($this->customer);

        foreach ([
            route('customer.order', ['id' => $theirs->id]),
            route('customer.order.confirmation', ['id' => $theirs->id]),
            route('customer.order.tracking', ['id' => $theirs->id]),
        ] as $url) {
            $this->get($url)->assertNotFound();
        }
    }

    /** An id that is not an order at all is a 404 too, not a 500. */
    public function test_an_unknown_order_id_is_not_found(): void
    {
        $this->actingAs($this->customer)
            ->get(route('customer.order', ['id' => 999111]))
            ->assertNotFound();
    }

    /** Money is paise formatted by Money; dates are dd/mm/yyyy hh:mm AM/PM in IST. */
    public function test_totals_and_dates_are_formatted_the_house_way(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 2]]);

        Livewire::actingAs($this->customer)
            ->test(OrderDetail::class, ['id' => $order->id])
            ->assertSee($order->grandTotal()->format(), false)
            ->assertSee(IstDate::dateTime($order->placed_at));

        $this->assertMatchesRegularExpression(
            '/^\d{2}\/\d{2}\/\d{4} \d{2}:\d{2} (AM|PM)$/',
            IstDate::dateTime($order->placed_at),
        );
    }

    /** Commission and payout are the marketplace's business, never the customer's. */
    public function test_no_screen_leaks_commission_or_payout(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 2]]);

        $this->assertGreaterThan(0, (int) $order->commission_total_paise);

        $this->actingAs($this->customer);

        foreach ($this->screenUrls($order->id) as $url) {
            $body = mb_strtolower((string) $this->get($url)->assertOk()->getContent());

            $this->assertStringNotContainsString('commission', $body);
            $this->assertStringNotContainsString('payout', $body);
            $this->assertStringNotContainsString(
                mb_strtolower($order->commissionTotal()->format()),
                $body,
            );
        }
    }

    /** Cancelling is a real move, and it owes the store an explanation. */
    public function test_the_customer_cancels_a_placed_order_with_a_reason(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);

        $screen = Livewire::actingAs($this->customer)->test(OrderDetail::class, ['id' => $order->id]);

        $screen->call('askToCancel')->assertSet('cancelling', true);

        $this->assertSame(OrderStatus::Placed, $order->refresh()->status);

        // A blank reason is refused on the field, per docs/rules/validation.md.
        $screen->set('cancelReason', '')
            ->call('cancelOrder')
            ->assertHasErrors(['cancelReason' => 'required']);

        $this->assertSame(OrderStatus::Placed, $order->refresh()->status);

        $screen->set('cancelReason', 'no')
            ->call('cancelOrder')
            ->assertHasErrors(['cancelReason' => 'min']);

        $screen->set('cancelReason', 'The delivery address I gave is wrong.')
            ->call('cancelOrder')
            ->assertHasNoErrors()
            ->assertSet('cancelling', false);

        $order->refresh();

        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertSame('The delivery address I gave is wrong.', $order->status_reason);
    }

    /**
     * The window closes when the rider has the goods. The button comes from
     * OrderStateMachine as OrderActor::Customer, so there is nothing to click —
     * and posting the call by hand changes nothing either.
     */
    public function test_a_dispatched_order_can_no_longer_be_cancelled(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);

        $this->walkToDispatched($order);

        Livewire::actingAs($this->customer)
            ->test(OrderDetail::class, ['id' => $order->id])
            ->assertDontSee('Request cancellation')
            ->set('cancelReason', 'I have changed my mind about this order.')
            ->call('cancelOrder');

        $this->assertSame(OrderStatus::Dispatched, $order->refresh()->status);
    }

    /** A closed order shows its reason instead of a half-filled timeline. */
    public function test_a_cancelled_order_shows_why_rather_than_progress(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);

        Livewire::actingAs($this->customer)
            ->test(OrderDetail::class, ['id' => $order->id])
            ->set('cancelReason', 'I ordered this from the wrong store.')
            ->call('cancelOrder')
            ->assertSee('I ordered this from the wrong store.');
    }

    /** "Track another order" searches the customer's own history and no wider. */
    public function test_the_tracking_lookup_finds_only_your_own_order(): void
    {
        $mine = $this->makePlacedOrder([[$this->item, 1]]);
        $theirs = $this->makeStrangersOrder();

        $screen = Livewire::actingAs($this->customer)->test(OrderTracking::class, ['id' => $mine->id]);

        $screen->set('lookup', '')->call('trackLookup')->assertHasErrors(['lookup' => 'required']);

        // Somebody else's real order number reads exactly like a made-up one.
        $screen->set('lookup', $theirs->order_number)
            ->call('trackLookup')
            ->assertHasErrors(['lookup'])
            ->assertNoRedirect();

        $screen->set('lookup', $mine->order_number)
            ->call('trackLookup')
            ->assertHasNoErrors()
            ->assertRedirect(route('customer.order.tracking', ['id' => $mine->id]));
    }

    /** Tracking reports the trail the state machine wrote, nothing invented. */
    public function test_tracking_reports_the_orders_own_status_trail(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);

        $this->walkToDelivered($order);
        $order->refresh();

        Livewire::actingAs($this->customer)
            ->test(OrderTracking::class, ['id' => $order->id])
            ->assertSee('Order placed successfully')
            ->assertSee('Delivered')
            ->assertSee(IstDate::dateTime($order->delivered_at));
    }

    /** The confirmation screen is a read: re-opening it moves nothing. */
    public function test_the_confirmation_screen_only_reads_the_order(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);

        Livewire::actingAs($this->customer)
            ->test(OrderConfirmation::class, ['id' => $order->id])
            ->assertSee($order->order_number)
            ->assertSee('Thank you for your order!');

        $this->assertSame(OrderStatus::Placed, $order->refresh()->status);
    }

    /** @return list<string> The three per-order URLs plus the list. */
    private function screenUrls(int $id): array
    {
        return [
            route('customer.orders'),
            route('customer.order', ['id' => $id]),
            route('customer.order.confirmation', ['id' => $id]),
            route('customer.order.tracking', ['id' => $id]),
        ];
    }
}
