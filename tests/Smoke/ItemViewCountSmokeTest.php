<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\Item;
use App\Models\ItemDailyView;
use App\Models\User;
use App\Support\IstDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Modules\Customer\Catalog\Livewire\ItemDetail;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\TestCase;

/**
 * Item page views: one per visitor per item per day, guests included.
 *
 *   php artisan test tests/Smoke/ItemViewCountSmokeTest.php
 */
final class ItemViewCountSmokeTest extends TestCase
{
    use BuildsAnOrder;
    use RefreshDatabase;

    private const BROWSER = 'Mozilla/5.0 (Linux; Android 14; CUBOT KINGKONG) AppleWebKit/537.36 Chrome/140.0 Mobile Safari/537.36';

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('view-count');
        $this->item = $this->makePublishedItem('Basmati rice');
    }

    public function test_a_visitor_counts_once_a_day_and_a_second_visitor_adds_one(): void
    {
        $this->open();
        $this->open();
        Livewire::test(ItemDetail::class, ['id' => $this->item->id])->call('step', 1)->call('selectTab', 'reviews');
        $this->assertSame(1, $this->total());

        $this->flushSession();
        $this->open();
        $this->assertSame(2, $this->total());
        $this->assertSame(1, ItemDailyView::query()->count(), 'one row per item per day');

        $this->travelTo(IstDate::today()->addDay()->setTime(0, 5));
        $this->open();
        $this->assertSame(3, $this->total());
        $this->assertSame(2, ItemDailyView::query()->count());
    }

    public function test_the_own_seller_and_admins_are_skipped_but_customers_and_other_sellers_count(): void
    {
        $this->open($this->owner);
        $this->open($this->marketplaceAdmin);
        $this->assertSame(0, $this->total());

        $this->open($this->customer);
        $this->flushSession();
        $this->open($this->makeRivalStore('view-count')->owner);
        $this->assertSame(2, $this->total());
    }

    public function test_bots_and_prefetches_are_skipped(): void
    {
        foreach (['Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)', 'facebookexternalhit/1.1', 'curl/8.5.0', ''] as $agent) {
            $this->open(agent: $agent);
        }

        $this->get($this->item->publicUrl(), ['User-Agent' => self::BROWSER, 'Sec-Purpose' => 'prefetch;prerender'])->assertOk();
        $this->assertSame(0, $this->total());
    }

    public function test_the_item_page_works_before_the_table_is_migrated(): void
    {
        Schema::drop('item_daily_views');

        $this->open();
    }

    public function test_the_nightly_prune_keeps_the_window(): void
    {
        foreach ([0, 29, 31, 60] as $daysAgo) {
            ItemDailyView::query()->insert([
                'item_id' => $this->item->id, 'viewed_on' => IstDate::today()->subDays($daysAgo)->toDateString(), 'views' => 1,
            ]);
        }

        $this->artisan('item-views:prune')->assertSuccessful();
        $this->assertSame(2, ItemDailyView::query()->count());
    }

    private function open(?User $as = null, string $agent = self::BROWSER): void
    {
        if ($as !== null) {
            $this->actingAs($as);
        }

        $this->get($this->item->publicUrl(), ['User-Agent' => $agent])->assertOk();
    }

    private function total(): int
    {
        return (int) ItemDailyView::query()->sum('views');
    }
}
