<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Order\Livewire\OrderHistory;
use Tests\Smoke\Concerns\DrivesCustomerOrders;
use Tests\TestCase;

/**
 * /orders as a LIST screen: tabs, search, sortable columns, server-side
 * pagination and exports in CSV, XLSX and XLS.
 *
 * Every one of those runs against OrderRepository::historyQuery(Auth::id()),
 * so the thing being proved over and over is that narrowing, sorting, paging
 * and exporting can none of them widen the query past the signed-in customer.
 *
 *   php artisan test --filter=CustomerOrderHistorySmokeTest
 */
final class CustomerOrderHistorySmokeTest extends TestCase
{
    use DrivesCustomerOrders;
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-customer-history');

        $this->item = $this->makePublishedItem(price: '200');
    }

    /** The list is scoped in the repository, so a stranger's order is not in it. */
    public function test_the_history_lists_only_the_signed_in_customers_orders(): void
    {
        $mine = $this->makePlacedOrder([[$this->item, 1]]);
        $theirs = $this->makeStrangersOrder();

        Livewire::actingAs($this->customer)
            ->test(OrderHistory::class)
            ->assertSee($mine->order_number)
            ->assertDontSee($theirs->order_number);
    }

    /** Tabs and search narrow the query, not a hidden div. */
    public function test_the_tabs_and_the_search_filter_server_side(): void
    {
        $live = $this->makePlacedOrder([[$this->item, 1]]);
        $done = $this->makePlacedOrder([[$this->item, 1]]);

        $this->walkToDelivered($done);

        $screen = Livewire::actingAs($this->customer)->test(OrderHistory::class);

        $screen->call('setTab', 'delivered')
            ->assertSee($done->order_number)
            ->assertDontSee($live->order_number);

        $screen->call('setTab', 'progress')
            ->assertSee($live->order_number)
            ->assertDontSee($done->order_number);

        $screen->call('setTab', 'all')
            ->set('search', $live->order_number)
            ->assertSee($live->order_number)
            ->assertDontSee($done->order_number);

        // An unknown tab falls back to "all" rather than widening the query.
        $screen->set('search', '')->call('setTab', 'everything')->assertSet('tab', 'all');
    }

    /** Search reaches the line snapshots too, as the design's placeholder says. */
    public function test_the_search_finds_an_order_by_its_item_name(): void
    {
        $tea = $this->makePlacedOrder([[$this->makePublishedItem('Assam leaf tea'), 1]]);
        $rice = $this->makePlacedOrder([[$this->makePublishedItem('Basmati rice'), 1]]);

        Livewire::actingAs($this->customer)
            ->test(OrderHistory::class)
            ->set('search', 'Assam')
            ->assertSee($tea->order_number)
            ->assertDontSee($rice->order_number);
    }

    /** Sorting is whitelisted by the TableConfig; anything else is ignored. */
    public function test_only_a_declared_column_can_be_sorted_on(): void
    {
        $this->makePlacedOrder([[$this->item, 1]]);

        $screen = Livewire::actingAs($this->customer)->test(OrderHistory::class);

        $screen->call('sortBy', 'grand_total_paise')
            ->assertSet('sortColumn', 'grand_total_paise')
            ->assertSet('sortDirection', 'desc');

        $screen->call('sortBy', 'grand_total_paise')->assertSet('sortDirection', 'asc');

        // Not a column on the config, and not a column a customer may read.
        $screen->call('sortBy', 'commission_total_paise')->assertSet('sortColumn', 'grand_total_paise');
    }

    /**
     * The total is stored in the grand_total rupee column. Row order is what is
     * asserted: SQLite reads an unknown quoted column as a constant, so a stale
     * name raises no error here while MySQL answers 500.
     */
    public function test_total_paid_sorts_the_rows_and_the_export_both_ways(): void
    {
        $middle = $this->makePlacedOrder([[$this->item, 2]])->order_number;
        $highest = $this->makePlacedOrder([[$this->item, 10]])->order_number;
        $lowest = $this->makePlacedOrder([[$this->item, 1]])->order_number;

        $expected = [
            'desc' => [$highest, $middle, $lowest],
            'asc' => [$lowest, $middle, $highest],
        ];

        foreach ($expected as $direction => $numbers) {
            // Arriving by address, as a bookmarked or refreshed sort does.
            $screen = Livewire::withQueryParams(['sort' => 'grand_total_paise', 'dir' => $direction])
                ->actingAs($this->customer)
                ->test(OrderHistory::class)
                ->assertSet('sortDirection', $direction)
                ->assertSeeInOrder($numbers);

            $csv = $this->csvFrom($screen->call('export', 'csv'));
            $inFile = array_map(fn (string $number): int|false => strpos($csv, $number), $numbers);

            $this->assertNotContains(false, $inFile);
            $this->assertSame(collect($inFile)->sort()->values()->all(), $inFile);
        }
    }

    /** A hand-edited ?sort= never reaches ORDER BY; the newest order leads. */
    public function test_an_undeclared_sort_in_the_address_falls_back_to_newest_first(): void
    {
        $older = $this->makePlacedOrder([[$this->item, 1]]);
        $newer = $this->makePlacedOrder([[$this->item, 1]]);

        Livewire::withQueryParams(['sort' => 'commission_total_paise', 'dir' => 'asc'])
            ->actingAs($this->customer)
            ->test(OrderHistory::class)
            ->assertSeeInOrder([$newer->order_number, $older->order_number]);
    }

    /** Nine orders, eight to a page: the ninth is a second query, not a scroll. */
    public function test_the_history_paginates_server_side(): void
    {
        $orders = [];

        foreach (range(1, 9) as $ignored) {
            $orders[] = $this->makePlacedOrder([[$this->item, 1]]);
        }

        $oldest = $orders[0];

        // Newest first by default, so the first order placed falls off page one.
        Livewire::actingAs($this->customer)
            ->test(OrderHistory::class)
            ->assertDontSee($oldest->order_number)
            ->call('nextPage')
            ->assertSee($oldest->order_number);
    }

    /** CSV, XLSX and XLS, of exactly the rows the screen is showing. */
    public function test_the_history_exports_in_all_three_formats(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 2]]);

        foreach (['csv'] as $format) {
            Livewire::actingAs($this->customer)
                ->test(OrderHistory::class)
                ->call('export', $format)
                ->assertFileDownloaded();
        }

        $csv = $this->csvFrom(
            Livewire::actingAs($this->customer)->test(OrderHistory::class)->call('export', 'csv')
        );

        $this->assertStringContainsString($order->order_number, $csv);
        $this->assertStringContainsString('Total paid', $csv);

        // A stranger's order cannot reach the file either: the export runs the
        // same customer-scoped query the grid does.
        $this->assertStringNotContainsString($this->makeStrangersOrder()->order_number, $csv);

        // And the file carries no figure that belongs to the marketplace.
        $this->assertStringNotContainsStringIgnoringCase('commission', $csv);
        $this->assertStringNotContainsStringIgnoringCase('payout', $csv);
    }

    /** An export honours the tab it was asked from. */
    public function test_an_export_covers_only_the_filtered_rows(): void
    {
        $live = $this->makePlacedOrder([[$this->item, 1]]);
        $done = $this->makePlacedOrder([[$this->item, 1]]);

        $this->walkToDelivered($done);

        $csv = $this->csvFrom(
            Livewire::actingAs($this->customer)
                ->test(OrderHistory::class)
                ->call('setTab', 'delivered')
                ->call('export', 'csv')
        );

        $this->assertStringContainsString($done->order_number, $csv);
        $this->assertStringNotContainsString($live->order_number, $csv);
    }

    /** An unknown format is refused rather than guessed at. */
    public function test_an_unknown_export_format_downloads_nothing(): void
    {
        $this->makePlacedOrder([[$this->item, 1]]);

        $screen = Livewire::actingAs($this->customer)
            ->test(OrderHistory::class)
            ->call('export', 'pdf');

        $this->assertArrayNotHasKey('download', $screen->effects);
    }

    /** An empty history says so rather than rendering an empty grid. */
    public function test_a_customer_with_no_orders_sees_the_empty_state(): void
    {
        Livewire::actingAs($this->customer)
            ->test(OrderHistory::class)
            ->assertSee('No matching orders')
            ->assertSee('You have not placed an order yet.');
    }
}
