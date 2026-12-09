<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\OrderStatus;
use App\Enums\SellerDocumentType;
use App\Models\Item;
use App\Models\Order;
use App\Support\IstDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Shell\Livewire\LiveCounts;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\TestCase;

/**
 * The seller dashboard: every section renders from real rows, and nothing on
 * it — counts, money, recent orders, low stock — ever comes from another store.
 *
 *   php artisan test --testsuite=Smoke --filter=SellerDashboard
 */
final class SellerDashboardSmokeTest extends TestCase
{
    use BuildsAnOrder, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-dashboard');
    }

    public function test_dashboard_renders_every_section_with_real_data(): void
    {
        $placed = $this->makePlacedOrder([[$this->makePublishedItem('Thali', '300'), 1]]);
        $delivered = $this->deliver($this->makePlacedOrder([[$this->makePublishedItem('Biryani', '450'), 2]]));
        $low = $this->withStock($this->makePublishedItem('Paneer tikka'), 3);
        $out = $this->withStock($this->makePublishedItem('Lassi'), 0);
        $this->withStock($this->makePublishedItem('Plenty pack'), 40);

        $this->actingAs($this->owner)
            ->get(route('seller.dashboard'))
            ->assertOk()
            ->assertSeeText(['Smoke Kitchen', 'Add item', 'Incoming orders', 'Stock & price', 'Store timings'])
            ->assertSeeText(['Waiting on you', 'In progress', "Today's orders", "Today's earnings"])
            ->assertSeeText(['Earned this month', 'On sale now', 'Minimum order', 'Trading right now'])
            ->assertSeeText(['Recent orders', $placed->order_number, $delivered->order_number, 'Smoke Customer'])
            ->assertSee(route('seller.order.show', $placed->id), false)
            ->assertSeeText($delivered->sellerPayout()->format())
            ->assertSeeText(['Low / out of stock', 'Paneer tikka', '3 left', 'Lassi', 'Out of stock'])
            ->assertSee(route('seller.item.edit', $low->id), false)
            ->assertSee(route('seller.item.edit', $out->id), false)
            ->assertDontSeeText('Plenty pack')
            ->assertSee('wire:poll.15s', false);
    }

    public function test_live_counts_are_this_stores_figures(): void
    {
        $this->makePlacedOrder([[$this->makePublishedItem('Thali', '300'), 1]]);
        $delivered = $this->deliver($this->makePlacedOrder([[$this->makePublishedItem('Biryani', '450'), 2]]));
        $this->rivalActivity();

        Livewire::actingAs($this->owner)
            ->test(LiveCounts::class)
            ->assertViewHas('waiting', 1)
            ->assertViewHas('todayOrders', 2)
            ->assertViewHas('today', fn ($t): bool => $t->orders === 1
                && $t->net->toPaise() === $delivered->seller_payout_paise);
    }

    public function test_another_stores_orders_and_stock_never_appear(): void
    {
        [$rivalOrder, $rivalItem] = $this->rivalActivity();

        $this->actingAs($this->owner)
            ->get(route('seller.dashboard'))
            ->assertOk()
            ->assertDontSeeText($rivalOrder->order_number)
            ->assertDontSee(route('seller.order.show', $rivalOrder->id), false)
            ->assertDontSeeText('Rival pack')
            ->assertDontSeeText($rivalOrder->sellerPayout()->format())
            ->assertSeeText('No orders yet');
    }

    public function test_kyc_banner_wording_matches_what_is_on_file(): void
    {
        $this->actingAs($this->owner);

        // Fixture store: every required paper verified — no banner at all.
        $this->get(route('seller.dashboard'))
            ->assertDontSeeText('KYC document you uploaded')
            ->assertDontSeeText('awaiting verification');

        $this->store->documents()->create([
            'type' => SellerDocumentType::required()[0]->value,
            'original_name' => 'extra.pdf',
            'path' => 'kyc/extra.pdf',
            'mime' => 'application/pdf',
            'size_bytes' => 1024,
        ]);

        $this->get(route('seller.dashboard'))
            ->assertSeeText('awaiting verification');

        // KYC is compulsory: with no verified papers the dashboard is out of reach.
        $this->store->documents()->delete();

        $this->get(route('seller.dashboard'))->assertRedirect(route('seller.status'));
    }

    /** Fixture shortcut: the status walk itself is SellerPayoutSmokeTest's job. */
    private function deliver(Order $order): Order
    {
        $order->forceFill([
            'status' => OrderStatus::Delivered->value,
            'delivered_at' => IstDate::now(),
        ])->save();

        return $order->refresh();
    }

    private function withStock(Item $item, int $qty): Item
    {
        $item->forceFill(['stock_qty' => $qty])->save();

        return $item->refresh();
    }

    /** @return array{0: Order, 1: Item} a placed + delivered rival order and a sold-out rival item */
    private function rivalActivity(): array
    {
        $order = $this->makeRivalOrder('smoke-dashboard');
        $order->forceFill([
            'status' => OrderStatus::Delivered->value,
            'placed_at' => IstDate::now(),
            'delivered_at' => IstDate::now(),
        ])->save();

        $item = $this->withStock($this->makeRivalItem($order->seller()->firstOrFail()), 0);

        return [$order->refresh(), $item];
    }
}
