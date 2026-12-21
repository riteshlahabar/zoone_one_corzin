<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Wallet\RequestWithdrawalAction;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Payout;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Admin\Dashboard\PendingMoney;
use Tests\Smoke\Concerns\RefundsProducts;
use Tests\TestCase;

/**
 * The dashboard's payments and refunds waiting on the admin.
 *
 *   php artisan test --filter=AdminDashboardPendingMoneySmokeTest
 */
final class AdminDashboardPendingMoneySmokeTest extends TestCase
{
    use RefreshDatabase;
    use RefundsProducts;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildOrderFixture('dash-pending');
    }

    public function test_an_empty_marketplace_says_nothing_is_pending(): void
    {
        $this->actingAs($this->marketplaceAdmin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Nothing pending. Every settlement is paid.')
            ->assertSee('Nothing pending. No refund request is waiting for a decision.');

        foreach (app(PendingMoney::class)->tiles() as $tile) {
            $this->assertSame('Nothing pending', $tile['hint'], $tile['label']);
        }
    }

    public function test_each_pending_item_is_counted_and_opens_its_own_screen(): void
    {
        $payout = Payout::query()->create([
            'seller_id' => $this->store->id, 'period_start' => now()->subWeek(), 'period_end' => now()->subDay(),
            'orders_count' => 1, 'gross_paise' => 20000, 'commission_paise' => 2000, 'net_paise' => 18000,
        ]);

        $this->saveBank();
        $this->creditWallet(80000);
        app(RequestWithdrawalAction::class)->handle($this->store, Money::fromPaise(50000), $this->owner);

        $delivered = $this->deliveredWith([[$this->makePublishedItem('Two pack', '200'), 2]]);
        $refund = $this->askFor($delivered, [$delivered->lines->first()->id => 1]);

        // Left captured, as when the automatic refund failed; cash is not counted.
        $stopped = $this->stoppedOrder(OrderStatus::Cancelled, 'razorpay');
        $this->stoppedOrder(OrderStatus::Cancelled, Payment::COD);

        $tiles = collect(app(PendingMoney::class)->tiles())->keyBy('label');
        $this->assertSame(['₹180.00', '1 to pay to stores'], [$tiles['Pending settlements']['value'], $tiles['Pending settlements']['hint']]);
        $this->assertSame(['₹500.00', '1 requested, not approved yet'], [$tiles['Withdrawal requests']['value'], $tiles['Withdrawal requests']['hint']]);
        $this->assertSame(['₹200.00', '1 requested, not approved yet'], [$tiles['Refund requests']['value'], $tiles['Refund requests']['hint']]);
        $this->assertSame([$stopped->grandTotal()->format(), '1 paid online, not refunded'], [$tiles['Cancelled orders to refund']['value'], $tiles['Cancelled orders to refund']['hint']]);
        $this->assertSame('Nothing pending', $tiles['Rejected orders to refund']['hint']);

        $this->actingAs($this->marketplaceAdmin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee(route('admin.payout.show', ['id' => $payout->id]), false)
            ->assertSee(route('admin.refund.show', ['id' => $refund->id]), false)
            ->assertSee($delivered->order_number)
            ->assertSee('Not approved yet');

        foreach ($tiles as $tile) {
            $this->get($tile['href'])->assertOk();
        }

        $this->get($tiles['Cancelled orders to refund']['href'])->assertSee($stopped->order_number);
    }

    private function stoppedOrder(OrderStatus $status, string $gateway): Order
    {
        $order = $this->makeOrder([[$this->makePublishedItem('Stopped '.$gateway), 1]]);
        $order->forceFill(['status' => $status->value])->saveQuietly();

        Payment::query()->create(['order_id' => $order->id, 'gateway' => $gateway, 'amount_paise' => $order->grand_total_paise])
            ->forceFill(['status' => 'paid', 'paid_at' => now()])->save();

        return $order;
    }
}
