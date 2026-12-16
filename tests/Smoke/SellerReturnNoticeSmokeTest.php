<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Payment\ConfirmCheckoutPaymentAction;
use App\Actions\Payment\StartCheckoutPaymentAction;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Payment\Contracts\PaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\Customer\Order\Livewire\OrderDetail as CustomerOrderDetail;
use Modules\Seller\Order\Livewire\IncomingOrders;
use Modules\Seller\Order\Livewire\OrderDetail;
use Tests\Smoke\Concerns\BuildsAReturnHistory;
use Tests\TestCase;

/**
 * The seller's notice on a new order from a customer who returned their last
 * five or more orders: where it shows, what it never reveals, and that the
 * seller still decides.
 *
 *   php artisan test --testsuite=Smoke --filter=SellerReturnNoticeSmokeTest
 */
final class SellerReturnNoticeSmokeTest extends TestCase
{
    use BuildsAReturnHistory, RefreshDatabase;

    private const NOTICE = 'This customer returned their last 5 orders';

    protected function setUp(): void
    {
        parent::setUp();

        config(['refunds.window_days' => 2]);
        $this->buildOrderFixture('smoke-return-notice');
        $this->item = $this->makePublishedItem();
    }

    public function test_four_returns_show_nothing_and_five_show_the_notice(): void
    {
        $this->returnsInARow(4, newest: 11);
        $order = $this->cashOrder();

        $this->incoming()->assertSee($order->order_number)->assertDontSeeHtml('data-return-notice');
        $this->detail($order)->assertDontSeeHtml('data-return-notice');

        $this->returnsInARow(1, newest: 10);

        $this->incoming()->assertSee(self::NOTICE);
        $this->detail($order)->assertSee(self::NOTICE)->assertSee('Accept order')->assertSee('Reject with a reason');
        $this->assertSame(OrderStatus::Placed, $order->refresh()->status);
    }

    /** The run was built elsewhere: this store learns the number and nothing more. */
    public function test_another_stores_details_never_leak(): void
    {
        $rival = $this->makeRivalStore('smoke-return-notice');
        $this->returnsInARow(5, store: $rival);
        $order = $this->cashOrder();
        $theirs = Order::query()->where('seller_id', $rival->id)->pluck('order_number')->all();

        foreach ([$this->incoming(), $this->detail($order)] as $screen) {
            $screen->assertSee(self::NOTICE)->assertDontSee($rival->store_name)->assertDontSee('Size or fit issue');
            array_map(fn (string $number) => $screen->assertDontSee($number), $theirs);
        }

        // The other store's order is a 404 here.
        $this->actingAs($this->owner)
            ->get(route('seller.order.show', ['id' => Order::query()->where('seller_id', $rival->id)->value('id')]))
            ->assertNotFound();

        $csv = $this->csvFrom($this->incoming()->call('export', 'csv'));
        $this->assertStringContainsString($this->customer->name, $csv);
        $this->assertStringNotContainsString('returned', $csv);
    }

    public function test_the_customer_is_not_shown_the_notice(): void
    {
        $this->returnsInARow(5);
        $order = $this->cashOrder();

        Livewire::actingAs($this->customer)->test(CustomerOrderDetail::class, ['id' => $order->id])
            ->assertSee($order->order_number)
            ->assertDontSee('returned their last')
            ->assertDontSeeHtml('data-return-notice');
    }

    public function test_a_flagged_order_is_accepted_cash_and_online(): void
    {
        $this->returnsInARow(5);

        foreach ([$this->cashOrder(), $this->paidOnlineOrder()] as $order) {
            $this->assertSame(OrderStatus::Placed, $order->status);
            $this->detail($order)->assertSee(self::NOTICE)->call('move', OrderStatus::Accepted->value);

            $this->assertSame(OrderStatus::Accepted, $order->refresh()->status);
            $this->detail($order)->assertDontSeeHtml('data-return-notice');
        }
    }

    public function test_a_flagged_order_is_rejected_cash_and_online(): void
    {
        $this->returnsInARow(5);
        $cash = $this->cashOrder();
        $online = $this->paidOnlineOrder();

        foreach ([$cash, $online] as $order) {
            $this->detail($order)
                ->call('move', OrderStatus::Rejected->value)
                ->set('reason', 'We cannot take this order today.')
                ->call('move', OrderStatus::Rejected->value)
                ->assertHasNoErrors();
        }

        $this->assertSame(OrderStatus::Rejected, $cash->refresh()->status);
        $this->assertSame(OrderStatus::Refunded, $online->refresh()->status);
        $this->assertSame(PaymentStatus::Refunded, Payment::query()->where('order_id', $online->id)->sole()->status);
    }

    public function test_the_queue_asks_for_returns_once_however_many_customers(): void
    {
        $this->returnsInARow(5);
        $this->cashOrder();
        $one = $this->returnQueries();

        for ($i = 0; $i < 4; $i++) {
            $other = $this->makeStrangersOrder()->customer;
            $this->returnsInARow(1, customer: $other);
            $this->cashOrder()->forceFill(['customer_id' => $other->id])->saveQuietly();
        }

        $this->assertSame(1, $one);
        $this->assertSame(1, $this->returnQueries());
    }

    private function returnQueries(): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->incoming();
        DB::disableQueryLog();

        return collect(DB::getQueryLog())->filter(fn (array $q): bool => str_contains($q['query'], 'return_accepted'))->count();
    }

    private function incoming()
    {
        return Livewire::actingAs($this->owner)->test(IncomingOrders::class);
    }

    private function detail(Order $order)
    {
        return Livewire::actingAs($this->owner)->test(OrderDetail::class, ['id' => $order->id]);
    }

    private function cashOrder(): Order
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);
        Payment::query()->create(['order_id' => $order->id, 'gateway' => Payment::COD, 'amount_paise' => $order->grand_total_paise]);

        return $order;
    }

    /** Paid through the same two Actions the checkout uses. */
    private function paidOnlineOrder(): Order
    {
        config(['payment.driver' => 'simulated']);
        $this->app->forgetInstance(PaymentGateway::class);

        $order = $this->makeOrder([[$this->item, 1]]);
        $order->forceFill(['checkout_reference' => 'RETURNNOTICE'])->save();

        $payment = app(StartCheckoutPaymentAction::class)->forOrders('RETURNNOTICE', (int) $this->customer->id)->sole();
        app(ConfirmCheckoutPaymentAction::class)
            ->fromGateway((string) $payment->gateway_order_id, 'sim_pay_return', (int) $payment->amount_paise);

        return $order->refresh();
    }
}
