<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Seller\DecideSellerAccountAction;
use App\Enums\SubscriptionStatus;
use App\Models\SellerSubscription;
use App\Models\SubscriptionPlan;
use App\Repositories\Contracts\DashboardRepositoryContract;
use App\Support\IstDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Booking\Livewire\BookingList;
use Modules\Admin\Dashboard\Livewire\Dashboard;
use Modules\Admin\Order\Livewire\OrderList;
use Modules\Admin\Seller\Livewire\SellerList;
use Modules\Admin\Subscription\Livewire\SellerSubscriptionList;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\TestCase;

/**
 * The admin dashboard's tiles: what "active" counts, where each tile leads,
 * and a period in the address bar that is not a period.
 *
 *   php artisan test --filter=AdminDashboardTilesSmokeTest
 */
final class AdminDashboardTilesSmokeTest extends TestCase
{
    use BuildsAnOrder;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(IstDate::today()->setDate(2026, 12, 16)->setTime(10, 0));
        $this->buildOrderFixture('dash-tiles');
        $this->actingAs($this->marketplaceAdmin);
    }

    public function test_a_suspended_vendors_stores_and_listings_are_not_active(): void
    {
        $this->makePublishedItem();
        $stats = app(DashboardRepositoryContract::class);
        $this->assertSame(1, $stats->vendorStats()['activeStores']);
        $this->assertSame([1, 0], [$stats->catalogueStats()['active'], $stats->catalogueStats()['inactive']]);

        app(DecideSellerAccountAction::class)->suspend($this->store->account, 'Repeated complaints.', $this->marketplaceAdmin);

        $this->assertSame(0, $stats->vendorStats()['activeStores']);
        $this->assertSame(1, $stats->vendorStats()['stores']);
        $this->assertSame([0, 1], [$stats->catalogueStats()['active'], $stats->catalogueStats()['inactive']]);
        Livewire::test(SellerList::class)->set('filters.visibility', 'live')->assertDontSee('Smoke Kitchen');
        Livewire::test(SellerList::class)->set('filters.visibility', 'hidden')->assertSee('Smoke Kitchen');
    }

    public function test_each_tile_opens_its_list_already_filtered(): void
    {
        $html = html_entity_decode((string) $this->get(route('admin.dashboard'))->assertOk()->getContent());
        $period = ['from' => '2026-12-01', 'to' => '2026-12-31'];

        $tiles = [
            'Active stores' => route('admin.seller.index', ['f' => ['visibility' => 'live']]),
            'Products waiting for approval' => route('admin.product-approval.index'),
            'Physical products' => null,
            'Food items' => null,
            'Services' => null,
            'Product orders' => route('admin.order.index', ['f' => ['business_type' => 'product', 'created_at' => $period]]),
            'Food orders' => route('admin.order.index', ['f' => ['business_type' => 'food', 'created_at' => $period]]),
            'Service bookings' => route('admin.booking.index', ['f' => ['created_at' => $period]]),
            'Active subscriptions' => route('admin.subscription.index', ['f' => ['period' => 'running']]),
            'Expired subscriptions' => route('admin.subscription.index', ['f' => ['period' => 'expired']]),
            'Expiring in 7 days' => route('admin.subscription.index', ['f' => ['period' => 'expiring']]),
        ];

        foreach ($tiles as $label => $url) {
            $this->assertSame($url, $this->tileLink($html, $label), $label);

            if ($url !== null) {
                $this->get($url)->assertOk();
            }
        }
    }

    public function test_the_order_and_booking_lists_filter_by_the_day_created(): void
    {
        $order = $this->makeOrder([[$this->makePublishedItem(), 1]]); // unpaid: no placed_at, still on the tile

        foreach (['2026-12-16' => true, '2026-12-17' => false] as $day => $listed) {
            $list = Livewire::test(OrderList::class)->set('filters.created_at', ['from' => $day, 'to' => '2026-12-31']);
            $listed ? $list->assertSee($order->order_number) : $list->assertDontSee($order->order_number);
        }

        Livewire::test(BookingList::class)->set('filters.created_at', ['from' => '2026-12-01', 'to' => '2026-12-31'])->assertOk();
    }

    public function test_the_subscription_filter_lists_what_the_tiles_count(): void
    {
        $this->subscription('Long plan', now()->addMonths(3));
        $this->subscription('Ending plan', now()->addDays(3));
        $this->subscription('Ended plan', now()->subDay());

        $stats = app(DashboardRepositoryContract::class)->subscriptionStats(now()->startOfMonth(), now()->endOfMonth());
        $this->assertSame([2, 1, 1], [$stats['active'], $stats['expired'], $stats['expiringSoon']]);

        foreach (['running' => ['Ending plan', 'Long plan'], 'expiring' => ['Ending plan'], 'expired' => ['Ended plan']] as $period => $plans) {
            $rows = Livewire::test(SellerSubscriptionList::class)->set('filters.period', $period)->viewData('rows');
            $this->assertEqualsCanonicalizing($plans, $rows->pluck('plan_name')->all(), $period);
        }
    }

    /** @param array<string, mixed> $query */
    #[DataProvider('badPeriods')]
    public function test_a_bad_period_in_the_address_shows_the_message(array $query, string $message, ?string $absent = null): void
    {
        $page = $this->get(route('admin.dashboard', $query))->assertOk()->assertSee($message)
            ->assertSee('01/12/2026 – 31/12/2026');

        if ($absent !== null) {
            $page->assertDontSee($absent);
        }
    }

    /** @return array<string, array{0: array<string, mixed>, 1: string, 2?: string}> */
    public static function badPeriods(): array
    {
        $reversed = 'The end date cannot be before the start date.';

        return [
            'garbage from' => [['period' => 'custom', 'from' => 'garbage', 'to' => '2026-12-10'], 'Choose a valid start date.', $reversed],
            'garbage to' => [['period' => 'custom', 'from' => '2026-12-10', 'to' => 'garbage'], 'Choose a valid end date.', $reversed],
            'reversed' => [['period' => 'custom', 'from' => '2026-12-10', 'to' => '2026-12-01'], $reversed],
            'missing from' => [['period' => 'custom', 'to' => '2026-12-10'], 'Choose the first day of the range.', $reversed],
            'unknown period' => [['period' => 'decade'], 'Choose one of the listed periods.'],
        ];
    }

    public function test_a_good_custom_period_and_a_stale_date_still_work(): void
    {
        $this->get(route('admin.dashboard', ['period' => 'custom', 'from' => '2026-12-05', 'to' => '2026-12-10']))
            ->assertOk()->assertSee('05/12/2026 – 10/12/2026');

        // Dates belong to the custom period only: a leftover one cannot spoil "today".
        $this->get(route('admin.dashboard', ['period' => 'today', 'from' => 'garbage']))
            ->assertOk()->assertSee('16/12/2026 – 16/12/2026');

        Livewire::test(Dashboard::class)->set('from', '2026-12-10')->assertHasErrors('to')
            ->set('to', '2026-12-01')->assertHasErrors('to')
            ->set('to', '2026-12-12')->assertHasNoErrors()
            ->assertSee('10/12/2026 – 12/12/2026');
    }

    /** The link around the tile with this label, or null when it has none. */
    private function tileLink(string $html, string $label): ?string
    {
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8"?>'.str_replace('&', '&amp;', $html));
        $tiles = (new \DOMXPath($dom))->query('//*[@data-stat-card][.//span[@class="statlabel" and normalize-space()="'.$label.'"]]');
        $this->assertGreaterThan(0, $tiles->length, "No tile called {$label}.");
        $tile = $tiles->item(0);

        // The card itself is the link when it has one.
        return $tile->hasAttribute('href') ? $tile->getAttribute('href') : null;
    }

    private function subscription(string $name, \DateTimeInterface $endsAt): void
    {
        $plan = SubscriptionPlan::query()->create(['name' => $name, 'price_paise' => 99900, 'duration_days' => 30, 'duration_months' => 1, 'is_active' => true]);
        $row = SellerSubscription::query()->create([
            'seller_id' => $this->store->id, 'subscription_plan_id' => $plan->id, 'plan_name' => $name,
            'price_paise' => 99900, 'duration_days' => 30, 'duration_months' => 1,
        ]);
        $row->forceFill([
            'status' => SubscriptionStatus::Active->value, 'starts_at' => now()->subMonth(), 'ends_at' => $endsAt, 'decided_at' => now(),
        ])->save();
    }
}
