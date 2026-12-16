<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\Enquiry;
use App\Support\IstDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Order\Livewire\OrderList;
use Modules\Admin\Report\Livewire\SalesReport;
use Modules\Customer\Order\Livewire\OrderHistory;
use Modules\Seller\Booking\Livewire\EnquiryInbox;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Smoke\Concerns\DrivesCustomerOrders;
use Tests\TestCase;

/**
 * List filters arrive in the address bar, so anything can be in them. A date
 * that is not a date is ignored, as the blank date box beside it says.
 *
 *   php artisan test --filter=ListFilterSmokeTest
 */
final class ListFilterSmokeTest extends TestCase
{
    use DrivesCustomerOrders;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildOrderFixture('list-filter');
    }

    /** @return array<string, array{0: mixed}> */
    public static function badDates(): array
    {
        return [
            'words' => [['from' => 'garbage', 'to' => 'x\' OR 1=1 --']],
            'impossible day' => [['from' => '2026-02-31', 'to' => '99-99-9999']],
            'nested list' => [['from' => ['2026-01-01'], 'to' => ['a' => ['b']]]],
            'not a range' => ['garbage'],
        ];
    }

    #[DataProvider('badDates')]
    public function test_a_bad_date_in_the_address_is_ignored(mixed $dates): void
    {
        $order = $this->makePlacedOrder([[$this->makePublishedItem(), 1]]);
        $this->actingAs($this->marketplaceAdmin);

        $this->get(route('admin.order.index', ['f' => ['placed_at' => $dates]]))->assertOk()->assertSee($order->order_number);
        $this->get(route('admin.report.sales', ['f' => ['delivered' => $dates]]))->assertOk();
        Livewire::test(OrderList::class)->set('filters.placed_at', $dates)->call('export', 'csv')->assertOk();
        Livewire::test(SalesReport::class)->set('filters.delivered', $dates)->assertOk();
    }

    public function test_a_good_date_still_filters_in_either_format(): void
    {
        $order = $this->makePlacedOrder([[$this->makePublishedItem(), 1]]);
        $this->actingAs($this->marketplaceAdmin);

        foreach ([IstDate::INPUT_DATE, IstDate::DATE] as $format) {
            $today = IstDate::today()->format($format);
            $tomorrow = IstDate::today()->addDay()->format($format);
            Livewire::test(OrderList::class)->set('filters.placed_at', ['from' => $today, 'to' => $today])->assertSee($order->order_number);
            Livewire::test(OrderList::class)->set('filters.placed_at', ['from' => $tomorrow, 'to' => 'garbage'])->assertDontSee($order->order_number);
        }
    }

    /** created_at and the 30-day line are read on one clock: not 5½ hours late. */
    public function test_the_customers_last_thirty_days_are_thirty_days(): void
    {
        $recent = $this->makePlacedOrder([[$this->makePublishedItem(), 1]]);
        $older = $this->makePlacedOrder([[$this->makePublishedItem('Older pack'), 1]]);
        $recent->forceFill(['created_at' => now()->subDays(30)->addHour()])->save();
        $older->forceFill(['created_at' => now()->subDays(30)->subHours(3)])->save();

        Livewire::actingAs($this->customer)->test(OrderHistory::class)->set('period', 'recent')
            ->assertSee($recent->order_number)->assertDontSee($older->order_number);
    }

    public function test_a_list_where_one_value_belongs_is_ignored(): void
    {
        $order = $this->makePlacedOrder([[$this->makePublishedItem(), 1]]);

        $this->actingAs($this->marketplaceAdmin)
            ->get(route('admin.order.index', ['f' => ['status' => ['x' => ['y']], 'payment' => ['x'], 'business_type' => ['x']]]))
            ->assertOk()->assertSee($order->order_number);
    }

    public function test_the_enquiry_filter_lists_all_once_and_it_means_all(): void
    {
        $item = $this->makePublishedItem();
        $open = $this->enquiry($item->id, 'Do you deliver on Sunday?');
        $answered = $this->enquiry($item->id, 'Is it fresh?', answered: true);

        $inbox = Livewire::actingAs($this->owner)->test(EnquiryInbox::class)
            ->assertSet('filters.tab', 'open')->assertSee($open->message)->assertDontSee($answered->message);
        $this->assertSame(1, substr_count($inbox->html(), '>All</option>'));

        $inbox->set('filters.tab', '')->assertSee($open->message)->assertSee($answered->message)
            ->set('filters.tab', 'answered')->assertDontSee($open->message)->assertSee($answered->message)
            ->call('clearFilters')->assertSee($open->message)->assertSee($answered->message);

        // An old bookmark still opens everything, with "All" selected.
        $this->get(route('seller.enquiry.index', ['f' => ['tab' => 'all']]))->assertOk()->assertSee($open->message)->assertSee($answered->message);
    }

    private function enquiry(int $itemId, string $message, bool $answered = false): Enquiry
    {
        $enquiry = new Enquiry;
        $enquiry->forceFill([
            'customer_id' => $this->customer->id, 'seller_id' => $this->store->id, 'item_id' => $itemId, 'message' => $message,
            'reply' => $answered ? 'Yes' : null, 'replied_at' => $answered ? now() : null,
        ])->save();

        return $enquiry;
    }
}
