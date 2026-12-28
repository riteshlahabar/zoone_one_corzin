<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\BusinessSetting;
use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use App\Support\BrandImages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Order\Livewire\OrderList;
use Modules\Admin\Refund\Livewire\RefundRequestList;
use Modules\Seller\Booking\Livewire\BookingQueue;
use Modules\Seller\Store\Livewire\StoreList;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\TestCase;

/**
 * The last small faults of the Chrome test: what an empty list says, the store
 * list's buttons and the uploaded logo on the 404 page.
 *
 *   php artisan test tests/Smoke/FinalChromeRoundSmokeTest.php
 */
final class FinalChromeRoundSmokeTest extends TestCase
{
    use BuildsAnOrder, RefreshDatabase;

    private const NOTHING_MATCHED = 'Nothing matched your search or filters.';

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildOrderFixture('final-round');
    }

    public function test_an_empty_list_tells_no_match_from_no_rows(): void
    {
        $orders = Livewire::actingAs($this->marketplaceAdmin)->test(OrderList::class)->assertSee('No orders yet.');

        $orders->set('search', 'zzz')->assertSee(self::NOTHING_MATCHED)->assertDontSee('No orders yet.')
            ->set('search', '')->assertSee('No orders yet.')
            ->set('filters.placed_at', ['from' => '', 'to' => ''])->assertSee('No orders yet.')
            ->set('filters.placed_at', ['from' => '2026-12-01', 'to' => ''])->assertSee(self::NOTHING_MATCHED)
            ->call('clearFilters')->assertSee('No orders yet.');
    }

    /** A filter the screen set itself is not something the person searched for. */
    public function test_a_list_that_opens_filtered_says_its_own_words_first(): void
    {
        Livewire::actingAs($this->marketplaceAdmin)->test(RefundRequestList::class)
            ->assertSet('filters.status', 'pending')->assertSee('No refund request is waiting for a decision.')
            ->set('filters.status', 'rejected')->assertSee(self::NOTHING_MATCHED);

        Livewire::actingAs($this->owner)->test(BookingQueue::class)
            ->assertSet('filters.stage', 'incoming')->assertSee('No bookings here yet.')
            ->set('filters.stage', 'completed')->assertSee(self::NOTHING_MATCHED);
    }

    public function test_the_store_list_uses_the_panel_row_buttons(): void
    {
        $html = Livewire::actingAs($this->owner)->test(StoreList::class)
            ->assertSeeInOrder(['aria-label="View"', 'aria-label="Edit"', 'aria-label="Unpublish: '], false)
            ->assertDontSee('btn-xs', false)->assertDontSee('Manage Items')->html();

        $this->assertSame(2, substr_count($html, 'class="crud-row-action'));
    }

    /** Owner, 28-12-2026: publishing is a button in words, not a play or pause icon. */
    public function test_the_store_list_says_publish_waiting_or_unpublish_in_words(): void
    {
        $link = route('seller.stores.show', ['id' => $this->store->id]).'#publish';

        foreach ([
            ['Publish', 'btn-success', false, null],
            ['Waiting for approval', 'btn-outline-warning', false, now()],
            ['Unpublish', 'btn-outline-secondary', true, null],
        ] as [$text, $tone, $published, $requested]) {
            $this->store->forceFill(['is_published' => $published, 'publish_requested_at' => $requested])->save();

            Livewire::actingAs($this->owner)->test(StoreList::class)
                ->assertSeeHtml("<a class=\"btn btn-sm {$tone} crud-row-publish\" href=\"{$link}\" aria-label=\"{$text}: {$this->store->store_name}\">{$text}</a>")
                ->assertDontSee('fa-circle-play', false)->assertDontSee('fa-circle-pause', false)->assertDontSee('fa-clock', false);
        }
    }

    public function test_the_404_page_shows_the_uploaded_logo(): void
    {
        $bundled = asset(BrandImages::BUNDLED_LOGO);
        $this->get('/no-such-page')->assertNotFound()->assertSee('<img src="'.$bundled.'"', false);

        BusinessSetting::query()->create(['business_name' => 'Test Bazaar', 'logo_path' => 'business/logo.webp']);
        app(BusinessSettingRepositoryContract::class)->forget();

        // A logo that cannot be streamed gives way to the bundled one.
        $this->get('/no-such-page')->assertNotFound()
            ->assertSee('<img src="'.BrandImages::logoUrl().'"', false)
            ->assertSee("this.src='{$bundled}'", false);
    }
}
