<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Order\AcceptOrderAction;
use App\Actions\Order\Data\PlaceOrderData;
use App\Actions\Order\DeliverOrderAction;
use App\Actions\Order\DispatchOrderAction;
use App\Actions\Order\MarkOrderReadyAction;
use App\Actions\Order\PlaceOrderAction;
use App\Actions\Order\StartPreparingOrderAction;
use App\Actions\Payout\BuildSettlementAction;
use App\Actions\Payout\Data\SettlementPeriod;
use App\Models\CommissionSlab;
use App\Models\GstRate;
use App\Pricing\ItemCommissionRate;
use App\Support\IstDate;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Catalog\Livewire\ItemForm;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * The figure under the price is the one the money path really takes: an order
 * of one unit at that price is charged the same commission at checkout, and
 * its settlement pays the store the same amount (plus the delivery fee, which
 * is the store's).
 *
 *   php artisan test --filter=YouWillReceiveMatchesPayoutSmokeTest
 */
final class YouWillReceiveMatchesPayoutSmokeTest extends TestCase
{
    use BuildsACustomerBasket, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The return-window gate is tested in SellerPaymentHoldSmokeTest.
        config(['refunds.window_days' => 0]);
        $this->buildBasketFixture('receive-payout');
    }

    public function test_the_line_equals_the_order_commission_and_the_settled_payout(): void
    {
        // Every part of the rule at once: a percentage, a flat fee and GST inside the price.
        CommissionSlab::query()->create([
            'name' => 'Receive override', 'seller_id' => $this->store->id, 'rate_bps' => 500,
            'flat_fee_paise' => 200, 'effective_from' => IstDate::today(), 'is_active' => true,
        ]);
        $this->store->account->forceFill(['gstin' => '27ABCDE1234F1Z5'])->save();
        $item = $this->makePublishedItem('Basmati rice', '118');
        $item->forceFill(['gst_rate_id' => GstRate::query()->where('rate_bps', 1800)->value('id')])->save();

        $line = Livewire::actingAs($this->owner)->test(ItemForm::class, ['id' => $item->id])
            ->assertSee('You will receive ₹111.00 per unit (₹118.00 price − ₹7.00 ZooneOne commission at 5% + ₹2.00 flat fee)')
            ->instance()->receiveLine('118', 'unit');
        $this->assertStringStartsWith('You will receive ₹111.00 per unit', $line['text']);

        $rate = app(ItemCommissionRate::class)->for($this->store->fresh(), $item->fresh());
        $shownCommission = $rate->commissionOn(Money::fromRupees('118'))->toPaise();
        $shownReceive = $rate->receivesFrom(Money::fromRupees('118'))->toPaise();
        $this->assertSame([700, 11100], [$shownCommission, $shownReceive]);

        $order = app(PlaceOrderAction::class)->handle(
            PlaceOrderData::delivery($this->addToBasket($item->fresh(), 1), $this->makeAddress()),
        );
        $this->assertSame($shownCommission, (int) $order->commission_total_paise);
        $this->assertSame($shownReceive, (int) $order->seller_payout_paise - (int) $order->delivery_fee_paise);
        $this->paidOnline($order); // only online money is settled

        foreach ([AcceptOrderAction::class, StartPreparingOrderAction::class, MarkOrderReadyAction::class,
            DispatchOrderAction::class, DeliverOrderAction::class] as $step) {
            app($step)->handle($order->refresh(), $this->owner);
        }

        $today = IstDate::date(IstDate::today());
        $payout = app(BuildSettlementAction::class)->handle($this->store, SettlementPeriod::between($today, $today));

        $this->assertSame($shownCommission, (int) $payout->commission_paise);
        $this->assertSame($shownReceive, (int) $payout->net_paise - (int) $order->delivery_fee_paise);
    }

    public function test_a_plain_percent_line_equals_the_order_line(): void
    {
        $item = $this->makePublishedItem('Ghee', '549.99');

        $text = Livewire::actingAs($this->owner)->test(ItemForm::class, ['id' => $item->id])
            ->instance()->receiveLine('549.99', 'unit')['text'];

        $order = app(PlaceOrderAction::class)->handle(
            PlaceOrderData::delivery($this->addToBasket($item, 1), $this->makeAddress()),
        );
        $orderLine = $order->lines->first();

        $this->assertSame(5500, (int) $orderLine->commission_paise);
        $this->assertSame("You will receive {$orderLine->netToSeller()->format()} per unit (₹549.99 price − ₹55.00 ZooneOne commission at 10%)", $text);
    }
}
