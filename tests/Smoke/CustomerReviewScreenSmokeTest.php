<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\UserRole;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Modules\Customer\Engagement\Livewire\ReviewsRatings;
use Tests\Smoke\Concerns\DrivesCustomerOrders;
use Tests\TestCase;

/**
 * Reviews & Ratings (lane B): pending lines, writing, editing, and the rules
 * SubmitReviewAction enforces — delivered orders only, the customer's own
 * order only, an item that was on it, and one review per line.
 *
 *   php artisan test --filter=CustomerReviewScreenSmokeTest
 */
final class CustomerReviewScreenSmokeTest extends TestCase
{
    use DrivesCustomerOrders;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('review-screen');
    }

    public function test_a_delivered_line_is_pending_and_can_be_reviewed_once(): void
    {
        $item = $this->makePublishedItem('Reviewed pack');
        $order = $this->makePlacedOrder([[$item, 1]]);
        $this->walkToDelivered($order);

        Livewire::actingAs($this->customer)
            ->test(ReviewsRatings::class)
            ->assertSee('Reviewed pack')
            ->assertSee('1 to review')
            ->call('startReview', $order->id, $item->id, 'Reviewed pack')
            ->assertSet('modalOpen', true)
            ->set('rating', 4)
            ->set('body', 'Fresh, well packed and on time.')
            ->call('saveReview')
            ->assertHasNoErrors()
            ->assertSet('modalOpen', false)
            ->assertSee('0 to review')
            ->assertSee('Fresh, well packed and on time.');

        $review = Review::query()->sole();
        $this->assertSame((int) $this->customer->id, (int) $review->customer_id);
        $this->assertSame((int) $this->store->id, (int) $review->seller_id);
        $this->assertSame(4, $review->rating);

        // A second submit for the same line is refused, not duplicated.
        Livewire::actingAs($this->customer)
            ->test(ReviewsRatings::class)
            ->call('startReview', $order->id, $item->id, 'Reviewed pack')
            ->set('rating', 5)
            ->set('body', 'Trying to review it twice.')
            ->call('saveReview')
            ->assertHasErrors('rating');

        $this->assertSame(1, Review::query()->count());
    }

    public function test_rating_and_body_are_validated_per_field(): void
    {
        $item = $this->makePublishedItem();
        $order = $this->makePlacedOrder([[$item, 1]]);
        $this->walkToDelivered($order);

        Livewire::actingAs($this->customer)
            ->test(ReviewsRatings::class)
            ->call('startReview', $order->id, $item->id, 'Family pack')
            ->set('body', 'short')
            ->call('saveReview')
            ->assertHasErrors(['rating' => 'between', 'body' => 'min'])
            ->assertDispatched('crud-focus-invalid', field: 'rating');

        $this->assertSame(0, Review::query()->count());
    }

    public function test_an_undelivered_order_cannot_be_reviewed(): void
    {
        $item = $this->makePublishedItem();
        $order = $this->makePlacedOrder([[$item, 1]]);

        Livewire::actingAs($this->customer)
            ->test(ReviewsRatings::class)
            ->call('startReview', $order->id, $item->id, 'Family pack')
            ->set('rating', 5)
            ->set('body', 'Not delivered yet but reviewing.')
            ->call('saveReview')
            ->assertHasErrors('rating');

        $this->assertSame(0, Review::query()->count());
    }

    public function test_another_customers_order_cannot_be_reviewed(): void
    {
        $item = $this->makePublishedItem();
        $order = $this->makePlacedOrder([[$item, 1]]);
        $this->walkToDelivered($order);

        Livewire::actingAs($this->makeStranger())
            ->test(ReviewsRatings::class)
            ->assertSee('0 to review')
            ->call('startReview', $order->id, $item->id, 'Family pack')
            ->set('rating', 1)
            ->set('body', 'Reviewing an order that is not mine.')
            ->call('saveReview')
            ->assertHasErrors('rating');

        $this->assertSame(0, Review::query()->count());
    }

    public function test_the_locked_ids_cannot_be_rewritten_from_the_browser(): void
    {
        $item = $this->makePublishedItem();
        $order = $this->makePlacedOrder([[$item, 1]]);
        $this->walkToDelivered($order);

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($this->customer)
            ->test(ReviewsRatings::class)
            ->set('reviewOrderId', 999);
    }

    public function test_a_review_can_be_edited_only_by_its_author(): void
    {
        $item = $this->makePublishedItem();
        $order = $this->makePlacedOrder([[$item, 1]]);
        $this->walkToDelivered($order);

        Livewire::actingAs($this->customer)
            ->test(ReviewsRatings::class)
            ->call('startReview', $order->id, $item->id, 'Family pack')
            ->set('rating', 3)
            ->set('body', 'It was fine, nothing special.')
            ->call('saveReview');

        $review = Review::query()->sole();

        Livewire::actingAs($this->customer)
            ->test(ReviewsRatings::class)
            ->call('editReview', $review->id)
            ->assertSet('rating', 3)
            ->set('rating', 5)
            ->set('body', 'Ordered again and it was excellent.')
            ->call('saveReview')
            ->assertHasNoErrors();

        $this->assertSame(5, $review->refresh()->rating);

        Livewire::actingAs($this->makeStranger())
            ->test(ReviewsRatings::class)
            ->call('editReview', $review->id)
            ->assertSet('modalOpen', false)
            ->assertSet('editingReviewId', null);

        $this->assertSame('Ordered again and it was excellent.', $review->refresh()->body);
    }

    public function test_the_submitted_list_exports_in_all_three_formats(): void
    {
        foreach (['csv', 'xlsx', 'xls'] as $format) {
            Livewire::actingAs($this->customer)
                ->test(ReviewsRatings::class)
                ->call('export', $format)
                ->assertFileDownloaded();
        }
    }

    private function makeStranger(): User
    {
        return User::query()->create([
            'name' => 'Someone Else',
            'email' => 'review-screen-stranger-'.uniqid().'@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Customer,
            'is_active' => true,
        ]);
    }
}
