<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\Data\VariantData;
use App\Actions\Catalog\SaveItemVariantAction;
use App\Enums\OrderStatus;
use App\Models\Item;
use App\Models\ItemDailyView;
use App\Models\Order;
use App\Repositories\Contracts\PopularItemRepositoryContract;
use App\Support\IstDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Tests\Smoke\Concerns\RefundsProducts;
use Tests\TestCase;

/**
 * The home page's "Popular products": most sold, then most viewed, then newest.
 *
 *   php artisan test tests/Smoke/PopularProductsSmokeTest.php
 */
final class PopularProductsSmokeTest extends TestCase
{
    use RefreshDatabase;
    use RefundsProducts;

    private Item $rice;

    private Item $dal;

    private Item $ghee;

    private Item $salt;

    /** Oldest to newest: rice, dal, ghee, salt. */
    protected function setUp(): void
    {
        parent::setUp();

        config(['refunds.window_days' => 2]);
        $this->buildOrderFixture('popular');
        $this->rice = $this->makePublishedItem('Basmati rice');
        $this->dal = $this->makePublishedItem('Toor dal');
        $this->ghee = $this->makePublishedItem('Cow ghee');
        $this->salt = $this->makePublishedItem('Rock salt');
        $this->fakeRazorpay();
    }

    public function test_sold_comes_before_viewed_and_viewed_before_newest(): void
    {
        $this->deliveredWith([[$this->rice, 1]]);
        $this->deliveredWith([[$this->dal, 3]]);
        $this->views($this->ghee, 5);
        $this->views($this->rice, 90); // already in as sold: never twice

        $this->assertStrip([$this->dal, $this->rice, $this->ghee, $this->salt]);
        $this->get(route('customer.home'))->assertOk()->assertSeeInOrder(['Toor dal', 'Basmati rice', 'Cow ghee', 'Rock salt']);
    }

    public function test_with_no_sales_or_views_it_is_the_newest(): void
    {
        $this->assertStrip([$this->salt, $this->ghee, $this->dal, $this->rice]);
        $this->assertSame([$this->salt->id, $this->ghee->id], $this->strip(2));
    }

    public function test_only_delivered_units_of_the_last_30_days_count(): void
    {
        $this->makePlacedOrder([[$this->rice, 9]]);
        $cancelled = $this->deliveredWith([[$this->dal, 9]]);
        Order::query()->whereKey($cancelled->id)->update(['status' => OrderStatus::Cancelled->value]);
        $old = $this->deliveredWith([[$this->ghee, 9]]);
        Order::query()->whereKey($old->id)->update(['delivered_at' => IstDate::today()->subDays(30)->endOfDay()]);

        $this->assertStrip([$this->salt, $this->ghee, $this->dal, $this->rice]);

        Order::query()->whereKey($old->id)->update(['delivered_at' => IstDate::today()->subDays(29)]);
        $this->assertStrip([$this->ghee, $this->salt, $this->dal, $this->rice]);
    }

    public function test_refunded_units_are_taken_off(): void
    {
        $order = $this->deliveredWith([[$this->rice, 3], [$this->salt, 1]], paidWith: 'popular');
        $this->deliveredWith([[$this->dal, 2]]);
        $this->assertStrip([$this->rice, $this->dal, $this->salt, $this->ghee]);

        $riceLine = (int) $order->lines()->where('item_id', $this->rice->id)->value('id');
        $this->approve($this->askFor($order, [$riceLine => 3]));

        $this->assertStrip([$this->dal, $this->salt, $this->ghee, $this->rice]);
    }

    /** An order line names the size bought; the strip shows the product. */
    public function test_units_of_a_variant_count_for_its_product(): void
    {
        $bag = app(SaveItemVariantAction::class)->handle($this->rice, VariantData::fromArray([
            'label' => '5 kg', 'price_rupees' => '900', 'stock_qty' => 20,
        ]));
        $this->deliveredWith([[$bag, 2]]);
        $this->deliveredWith([[$this->rice, 2]]);
        $this->deliveredWith([[$this->dal, 3]]);

        $this->assertStrip([$this->rice, $this->dal, $this->salt, $this->ghee]);
    }

    public function test_old_views_do_not_count(): void
    {
        $this->views($this->rice, 50, daysAgo: 30);
        $this->views($this->dal, 1, daysAgo: 29);

        $this->assertStrip([$this->dal, $this->salt, $this->ghee, $this->rice]);
    }

    /** The order is cached; who may see and buy an item is not. */
    public function test_stock_and_visibility_are_fresh_while_the_ranking_is_cached(): void
    {
        $this->deliveredWith([[$this->rice, 5]]);
        $this->assertSame($this->rice->id, $this->strip()[0]);

        $this->rice->forceFill(['is_in_stock' => false])->save();
        $this->assertSame(
            [$this->salt->id, $this->ghee->id, $this->dal->id],
            app(PopularItemRepositoryContract::class)->popularPubliclyListed(4)->modelKeys(),
        );
    }

    public function test_the_home_page_works_before_the_views_table_is_migrated(): void
    {
        $this->deliveredWith([[$this->rice, 1]]);
        Schema::drop('item_daily_views');
        Cache::flush();

        $this->get(route('customer.home'))->assertOk()->assertSeeInOrder(['Basmati rice', 'Rock salt']);
    }

    private function views(Item $item, int $views, int $daysAgo = 0): void
    {
        ItemDailyView::query()->insert([
            'item_id' => $item->id, 'viewed_on' => IstDate::today()->subDays($daysAgo)->toDateString(), 'views' => $views,
        ]);
    }

    /** @return list<int> the strip with a newly worked out ranking */
    private function strip(int $limit = 4): array
    {
        Cache::flush();

        return app(PopularItemRepositoryContract::class)->popularPubliclyListed($limit)->modelKeys();
    }

    /** @param  list<Item>  $expected */
    private function assertStrip(array $expected): void
    {
        $this->assertSame(array_map(fn (Item $item): int => (int) $item->id, $expected), $this->strip());
    }
}
