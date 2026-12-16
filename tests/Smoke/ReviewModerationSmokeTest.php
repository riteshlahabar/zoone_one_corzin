<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Engagement\SubmitReviewAction;
use App\Actions\Engagement\UpdateReviewAction;
use App\Actions\Review\HideReviewAction;
use App\Actions\Review\SaveReviewSettingsAction;
use App\Enums\ReviewHideReason;
use App\Enums\ReviewStatus;
use App\Enums\UserRole;
use App\Models\Item;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use App\Repositories\Contracts\ReviewRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Review\Livewire\ReviewModeration;
use Modules\Admin\Setting\Livewire\ReviewSettingsForm;
use Modules\Customer\Catalog\Livewire\ItemDetail;
use Tests\Smoke\Concerns\DrivesCustomerOrders;
use Tests\TestCase;

/**
 * Decided 09-12-2026: 4★ and up go live at once, 1–3★ wait for an admin, an
 * admin hides only with a reason, and the home page shows stores averaging
 * at least 4.0 over at least 3 published reviews (both admin settings).
 *
 *   php artisan test --testsuite=Smoke --filter=ReviewModerationSmokeTest
 */
final class ReviewModerationSmokeTest extends TestCase
{
    use DrivesCustomerOrders, RefreshDatabase;

    private Item $item;

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('review-moderation');
        $this->item = $this->makePublishedItem('Masala dosa');
        $this->order = $this->makePlacedOrder([[$this->item, 1]]);
        $this->walkToDelivered($this->order);
    }

    private function submit(int $stars, string $body = 'A genuine review written after delivery.'): Review
    {
        return app(SubmitReviewAction::class)->handle($this->customer, $this->order->id, $this->item->id, $stars, $body);
    }

    /** Published reviews from separate customers, straight to the table. */
    private function publishedReviews(array $stars): void
    {
        foreach ($stars as $i => $rating) {
            $customer = User::query()->create([
                'name' => "Reviewer {$i}", 'email' => "reviewer-{$i}-".uniqid().'@zooneone.test',
                'password' => 'password', 'role' => UserRole::Customer, 'is_active' => true,
            ]);
            $review = new Review(['rating' => $rating, 'body' => "Published review number {$i}."]);
            $review->forceFill([
                'customer_id' => $customer->id, 'seller_id' => $this->store->id,
                'order_id' => $this->order->id, 'item_id' => $this->item->id,
                'status' => ReviewStatus::Published,
            ])->save();
        }
    }

    private function storeCount(): int
    {
        return app(ReviewRepositoryContract::class)->ratingForSeller((int) $this->store->id)->count;
    }

    public function test_four_stars_and_up_go_live_and_lower_ones_wait(): void
    {
        $this->assertSame(ReviewStatus::Published, $this->submit(4)->status);
        $this->assertSame(1, $this->storeCount());

        Review::query()->delete();
        $low = $this->submit(2);

        $this->assertSame(ReviewStatus::Pending, $low->status);
        $this->assertSame(0, $this->storeCount(), 'A waiting review must not move the average.');
    }

    public function test_admin_publishes_a_waiting_review_and_it_starts_to_count(): void
    {
        $review = $this->submit(3);

        Livewire::actingAs($this->marketplaceAdmin)->test(ReviewModeration::class, ['id' => $review->id])
            ->call('publish');

        $this->assertSame(ReviewStatus::Published, $review->fresh()->status);
        $this->assertSame($this->marketplaceAdmin->id, $review->fresh()->moderated_by);
        $this->assertSame(1, $this->storeCount());
    }

    public function test_hiding_needs_a_listed_reason(): void
    {
        $review = $this->submit(1);
        $page = Livewire::actingAs($this->marketplaceAdmin)->test(ReviewModeration::class, ['id' => $review->id]);

        $page->call('askHide')->call('hide')->assertHasErrors(['reason' => 'required']);
        $page->set('reason', 'it-is-negative')->call('hide')->assertHasErrors(['reason']);
        $this->assertSame(ReviewStatus::Pending, $review->fresh()->status);

        $page->set('reason', ReviewHideReason::Abusive->value)->call('hide')->assertHasNoErrors();
        $this->assertSame(ReviewStatus::Hidden, $review->fresh()->status);
        $this->assertSame(ReviewHideReason::Abusive, $review->fresh()->hide_reason);
    }

    public function test_an_edit_is_moderated_again_and_cannot_unhide(): void
    {
        $review = $this->submit(5);
        app(UpdateReviewAction::class)->handle($review, 1, 'Changed my mind after a week of use.');
        $this->assertSame(ReviewStatus::Pending, $review->fresh()->status);

        app(HideReviewAction::class)->handle($review->fresh(), ReviewHideReason::Spam, $this->marketplaceAdmin);
        app(UpdateReviewAction::class)->handle($review->fresh(), 5, 'Rewritten to look positive this time.');
        $this->assertSame(ReviewStatus::Hidden, $review->fresh()->status);
    }

    public function test_the_product_page_lists_only_published_reviews(): void
    {
        $this->submit(2, 'Waiting low review text here.');
        $this->publishedReviews([5]);

        Livewire::test(ItemDetail::class, ['id' => $this->item->id])
            ->call('selectTab', 'reviews')
            ->assertSee('Published review number 0.')
            ->assertDontSee('Waiting low review text here.')
            ->assertSee('Reviews (1)');
    }

    public function test_home_shows_top_rated_stores_only_with_enough_reviews(): void
    {
        $this->publishedReviews([5, 4]);
        $this->get('/')->assertOk()->assertSee('Popular local stores')->assertDontSee('Top-rated local stores');

        $this->publishedReviews([4]);
        $this->get('/')->assertOk()->assertSee('Top-rated local stores')->assertSee('4.3 (3 reviews)');
    }

    public function test_one_review_is_not_called_reviews(): void
    {
        app(SaveReviewSettingsAction::class)->handle(4.0, 1, 6);
        $this->publishedReviews([5]);

        $this->get('/')->assertOk()->assertSee('5.0 (1 review)')->assertDontSee('1 reviews');
    }

    public function test_a_store_below_the_minimum_average_is_not_top_rated(): void
    {
        $this->publishedReviews([3, 4, 4]); // 3.7
        $this->get('/')->assertOk()->assertDontSee('Top-rated local stores');

        Livewire::actingAs($this->marketplaceAdmin)->test(ReviewSettingsForm::class)
            ->set('minAverage', '3.5')->call('save')->assertHasNoErrors();
        $this->get('/')->assertOk()->assertSee('Top-rated local stores');
    }

    public function test_settings_validate_each_field(): void
    {
        Livewire::actingAs($this->marketplaceAdmin)->test(ReviewSettingsForm::class)
            ->set('minAverage', '6')->set('minReviews', '0')->set('storeLimit', '')
            ->call('save')
            ->assertHasErrors(['minAverage' => 'between', 'minReviews' => 'between', 'storeLimit' => 'required']);
    }

    public function test_admin_screens_are_admin_only(): void
    {
        $review = $this->submit(2);

        foreach ([route('admin.review.index'), route('admin.review.show', $review->id), route('admin.setting.reviews')] as $url) {
            $this->actingAs($this->marketplaceAdmin)->get($url)->assertOk();
            $this->actingAs($this->customer)->get($url)->assertForbidden();
        }
    }

    /** The buyer of a variation reviews the variation's row; its product page must count it. */
    public function test_a_products_page_counts_and_lists_its_variations_reviews(): void
    {
        $this->publishedReviews([5]);
        $big = new Item([
            'seller_id' => $this->store->id, 'category_id' => $this->item->category_id, 'parent_item_id' => $this->item->id,
            'name' => 'Masala dosa', 'slug' => 'masala-dosa-large', 'unit_label' => 'Large', 'price_paise' => 30000,
        ]);
        $big->forceFill(['status' => $this->item->status->value])->save();
        $other = $this->makePublishedItem('Idli');

        $reviewer = Review::query()->value('customer_id');
        foreach ([[4, $big, 'Large one was lovely.', ReviewStatus::Published], [1, $big, 'Hidden words.', ReviewStatus::Hidden], [2, $other, 'About the idli.', ReviewStatus::Published]] as [$stars, $item, $body, $status]) {
            $review = new Review(['rating' => $stars, 'body' => $body]);
            $review->forceFill([
                'customer_id' => $status === ReviewStatus::Hidden ? $this->customer->id : $reviewer, 'seller_id' => $this->store->id, 'order_id' => $this->order->id,
                'item_id' => $item->id, 'status' => $status,
            ])->save();
        }

        $rating = app(ReviewRepositoryContract::class)->ratingForItem((int) $this->item->id);
        $this->assertSame(2, $rating->count);

        Livewire::test(ItemDetail::class, ['id' => $this->item->id])
            ->assertSee('Reviews (2)')->assertSee($rating->label())
            ->call('selectTab', 'reviews')
            ->assertSee('Large one was lovely.')->assertSee('Published review number 0.')
            ->assertDontSee('Hidden words.')->assertDontSee('About the idli.');
    }
}
