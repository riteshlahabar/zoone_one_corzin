<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Engagement\RatePurchaseAction;
use App\Enums\ReviewSource;
use App\Enums\ReviewStatus;
use App\Models\Item;
use App\Models\Order;
use App\Models\Review;
use App\Repositories\Contracts\ReviewRepositoryContract;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Review\Livewire\ReviewList as AdminReviewList;
use Modules\Admin\Review\Livewire\ReviewModeration;
use Modules\Customer\Engagement\Livewire\ReviewsRatings;
use Modules\Customer\Store\Livewire\StoreProfile;
use Modules\Seller\Review\Livewire\ReviewList as SellerReviewList;
use Tests\Smoke\Concerns\DrivesCustomerOrders;
use Tests\TestCase;

/**
 * Where a review of the shop itself is read and moderated.
 *
 *   php artisan test --filter=ShopReviewPagesSmokeTest
 */
final class ShopReviewPagesSmokeTest extends TestCase
{
    use DrivesCustomerOrders, RefreshDatabase;

    private Item $item;

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('shop-review-pages');
        $this->item = $this->makePublishedItem('Masala dosa');
        $this->order = $this->makePlacedOrder([[$this->item, 1]]);
        $this->walkToDelivered($this->order);
    }

    private function rate(int $shop, string $words, int $product = 5): Review
    {
        app(RatePurchaseAction::class)->handle($this->customer, ReviewSource::Order, $this->order->id, [
            'store' => ['rating' => $shop, 'body' => $words],
            'i'.$this->item->id => ['rating' => $product, 'body' => 'Words about the dosa.'],
        ]);

        return Review::query()->whereNull('item_id')->sole();
    }

    public function test_the_shop_page_shows_the_ratings_and_the_shops_comments(): void
    {
        $this->rate(4, 'Polite <b>staff</b>.');

        Livewire::test(StoreProfile::class, ['id' => $this->store->id])
            ->assertSee('4.5 ★')->assertSee('2 reviews')
            ->call('showTab', 'reviews')
            ->assertSee('4.5 (2 reviews)')->assertSee('4.0 (1 review)')
            ->assertSee('Polite <b>staff</b>.')->assertDontSee('Words about the dosa.');
    }

    public function test_the_shops_comments_come_a_page_at_a_time(): void
    {
        foreach (range(1, 6) as $n) {
            $review = new Review(['rating' => 5, 'body' => "Shop comment {$n}."]);
            $review->forceFill([
                'customer_id' => $this->customer->id, 'seller_id' => $this->store->id, 'order_id' => $this->order->id,
                'store_review_key' => "test-{$n}", 'status' => ReviewStatus::Published,
            ])->save();
        }

        Livewire::test(StoreProfile::class, ['id' => $this->store->id])->call('showTab', 'reviews')
            ->assertSee('Shop comment 6.')->assertDontSee('Shop comment 1.')
            ->call('nextPage', 'comments')->assertSee('Shop comment 1.')->assertDontSee('Shop comment 6.');
    }

    public function test_a_low_shop_rating_waits_until_the_admin_publishes_it(): void
    {
        $review = $this->rate(2, 'Rude at the counter.');
        $page = fn () => Livewire::test(StoreProfile::class, ['id' => $this->store->id])->call('showTab', 'reviews');

        $page()->assertDontSee('Rude at the counter.');
        Livewire::actingAs($this->owner)->test(SellerReviewList::class)->assertDontSee('Rude at the counter.');

        Livewire::actingAs($this->marketplaceAdmin)->test(ReviewModeration::class, ['id' => $review->id])
            ->assertSee('Shop review')->call('publish');

        $page()->assertSee('Rude at the counter.');
        $this->assertSame(2, app(ReviewRepositoryContract::class)->ratingForSeller((int) $this->store->id)->count);
    }

    public function test_the_panels_tell_shop_and_product_reviews_apart(): void
    {
        $this->rate(5, 'Words about the shop.');
        $admin = Livewire::actingAs($this->marketplaceAdmin)->test(AdminReviewList::class)->set('filters.status', '');
        $csv = $this->csvFrom($admin->set('filters.subject', 'store')
            ->assertSee('Words about the shop.')->assertDontSee('Words about the dosa.')->call('export', 'csv'));
        $this->assertStringContainsString('Words about the shop.', $csv);
        $this->assertStringNotContainsString('Words about the dosa.', $csv);
        $admin->set('filters.subject', 'order')->assertSee('Words about the dosa.')->assertDontSee('Words about the shop.');

        Livewire::actingAs($this->owner)->test(SellerReviewList::class)
            ->assertSee('Words about the shop.')->assertSee('Words about the dosa.')
            ->set('filters.subject', 'store')->assertDontSee('Words about the dosa.');
    }

    public function test_the_customer_edits_a_shop_review_and_may_empty_its_words(): void
    {
        $review = $this->rate(5, 'Good.');

        Livewire::actingAs($this->customer)->withQueryParams(['order' => (string) $this->order->id])
            ->test(ReviewsRatings::class)->assertSee('Shop review')
            ->call('editReview', $review->id)->set('rating', 3)->set('body', '')->call('saveReview')->assertHasNoErrors();

        $this->assertSame(ReviewStatus::Pending, $review->refresh()->status);
        $this->assertSame('', $review->body);
    }

    public function test_the_database_takes_one_shop_review_per_order(): void
    {
        $first = $this->rate(5, 'Good.');
        $second = $first->replicate();

        $this->expectException(UniqueConstraintViolationException::class);
        $second->save();
    }
}
