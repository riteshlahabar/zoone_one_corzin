<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\UserRole;
use App\Models\Item;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use App\Repositories\Contracts\ReviewRepositoryContract;
use App\Repositories\ReviewRepository;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Smoke\Concerns\DrivesCustomerOrders;
use Tests\TestCase;

/**
 * The reviews table, model and ReviewRepository.
 *
 * The seller average is the one read another lane is built on top of, so it is
 * pinned here hard: the count travels with the average, an unrated store is a
 * value and not a null, and a page of stores is one query however many are on
 * it.
 *
 * The rest is the IDOR and mass-assignment proof. A review carries a customer,
 * a store, an order and an item, none of which may arrive from a form.
 *
 *   php artisan test --filter=CustomerReviewDomainSmokeTest
 */
final class CustomerReviewDomainSmokeTest extends TestCase
{
    use DrivesCustomerOrders;
    use RefreshDatabase;

    private ReviewRepositoryContract $reviews;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('review-domain');
        $this->reviews = app(ReviewRepositoryContract::class);
    }

    public function test_the_contract_resolves_to_the_repository(): void
    {
        $this->assertInstanceOf(ReviewRepository::class, $this->reviews);
    }

    public function test_a_seller_average_carries_the_count_behind_it(): void
    {
        $item = $this->makePublishedItem();
        $order = $this->makePlacedOrder([[$item, 1]]);

        $this->leaveReview($order, $item, 5);
        $this->leaveReview($order, $item, 4, $this->makeSecondCustomer());

        $rating = $this->reviews->ratingForSeller($this->store->id);

        $this->assertSame(4.5, $rating->average);
        $this->assertSame(2, $rating->count);
        $this->assertSame('4.5 (2 reviews)', $rating->label());
        $this->assertFalse($rating->isUnrated());
    }

    public function test_the_average_is_rounded_to_one_decimal(): void
    {
        $item = $this->makePublishedItem();
        $order = $this->makePlacedOrder([[$item, 1]]);

        // 5, 4, 4 averages 4.3333, which must never reach a card in full.
        $this->leaveReview($order, $item, 5);
        $this->leaveReview($order, $item, 4, $this->makeSecondCustomer());
        $this->leaveReview($order, $item, 4, $this->makeSecondCustomer('third'));

        $rating = $this->reviews->ratingForSeller($this->store->id);

        $this->assertSame(4.3, $rating->average);
        $this->assertSame('4.3', $rating->stars());
    }

    public function test_an_unrated_store_is_a_value_not_a_null(): void
    {
        $rating = $this->reviews->ratingForSeller($this->store->id);

        $this->assertTrue($rating->isUnrated());
        $this->assertSame(0, $rating->count);
        $this->assertSame('New', $rating->label());
    }

    public function test_a_page_of_stores_is_one_query_and_every_id_comes_back(): void
    {
        $item = $this->makePublishedItem();
        $order = $this->makePlacedOrder([[$item, 1]]);
        $this->leaveReview($order, $item, 5);

        $rival = $this->makeRivalStore('review-bulk');

        DB::enableQueryLog();
        $ratings = $this->reviews->ratingsForSellers([$this->store->id, $rival->id]);
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertCount(1, $queries, 'A page of provider cards must not be N+1.');

        // The unrated store is present rather than missing, so a card never
        // has to check the key exists before formatting it.
        $this->assertArrayHasKey($rival->id, $ratings);
        $this->assertTrue($ratings[$rival->id]->isUnrated());
        $this->assertSame(5.0, $ratings[$this->store->id]->average);
        $this->assertSame(1, $ratings[$this->store->id]->count);
        $this->assertSame('5.0 (1 review)', $ratings[$this->store->id]->label());
    }

    public function test_an_empty_id_list_asks_no_question_of_the_database(): void
    {
        DB::enableQueryLog();
        $ratings = $this->reviews->ratingsForSellers([]);
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertSame([], $ratings);
        $this->assertCount(0, $queries);
    }

    public function test_an_item_average_is_separate_from_its_stores(): void
    {
        $reviewed = $this->makePublishedItem('Reviewed pack');
        $other = $this->makePublishedItem('Other pack', '250');
        $order = $this->makePlacedOrder([[$reviewed, 1], [$other, 1]]);

        $this->leaveReview($order, $reviewed, 5);
        $this->leaveReview($order, $other, 1);

        $this->assertSame(5.0, $this->reviews->ratingForItem($reviewed->id)->average);
        $this->assertSame(1.0, $this->reviews->ratingForItem($other->id)->average);
        $this->assertSame(3.0, $this->reviews->ratingForSeller($this->store->id)->average);
    }

    public function test_pending_reviews_are_delivered_lines_without_one(): void
    {
        $item = $this->makePublishedItem();
        $order = $this->makePlacedOrder([[$item, 1]]);

        // Not delivered yet, so nothing is waiting on the customer.
        $this->assertSame(0, $this->reviews->pendingQuery($this->customer->id)->count());

        $this->walkToDelivered($order);
        $this->assertSame(1, $this->reviews->pendingQuery($this->customer->id)->count());

        $this->leaveReview($order, $item, 4);
        $this->assertSame(0, $this->reviews->pendingQuery($this->customer->id)->count());
    }

    public function test_one_pending_list_never_shows_another_customers_order(): void
    {
        $item = $this->makePublishedItem();
        $this->walkToDelivered($this->makePlacedOrder([[$item, 1]]));

        $stranger = $this->makeSecondCustomer();

        $this->assertSame(1, $this->reviews->pendingQuery($this->customer->id)->count());
        $this->assertSame(0, $this->reviews->pendingQuery($stranger->id)->count());
    }

    public function test_a_review_id_from_a_form_cannot_resolve_outside_the_account(): void
    {
        $item = $this->makePublishedItem();
        $order = $this->makePlacedOrder([[$item, 1]]);
        $mine = $this->leaveReview($order, $item, 5);

        $stranger = $this->makeSecondCustomer();

        $this->assertNotNull($this->reviews->findForCustomer($mine->id, $this->customer->id));
        $this->assertNull($this->reviews->findForCustomer($mine->id, $stranger->id));
    }

    public function test_a_line_cannot_be_reviewed_twice(): void
    {
        $item = $this->makePublishedItem();
        $order = $this->makePlacedOrder([[$item, 1]]);

        $this->assertFalse(
            $this->reviews->existsForOrderItem($this->customer->id, $order->id, $item->id)
        );

        $this->leaveReview($order, $item, 5);

        $this->assertTrue(
            $this->reviews->existsForOrderItem($this->customer->id, $order->id, $item->id)
        );

        // The repository read is the polite check; the unique index is the one
        // that holds when two submits race each other.
        $this->expectException(QueryException::class);
        $this->leaveReview($order, $item, 1);
    }

    public function test_the_customer_figures_drive_the_stat_tiles(): void
    {
        $first = $this->makePublishedItem('First pack');
        $second = $this->makePublishedItem('Second pack', '300');
        $order = $this->makePlacedOrder([[$first, 1], [$second, 1]]);

        $this->leaveReview($order, $first, 5);
        $this->leaveReview($order, $second, 4);

        $this->assertSame(2, $this->reviews->countForCustomer($this->customer->id));
        $this->assertSame(4.5, $this->reviews->ratingGivenByCustomer($this->customer->id)->average);

        $stranger = $this->makeSecondCustomer();
        $this->assertSame(0, $this->reviews->countForCustomer($stranger->id));
        $this->assertTrue($this->reviews->ratingGivenByCustomer($stranger->id)->isUnrated());
    }

    public function test_the_history_query_is_scoped_and_newest_first(): void
    {
        $first = $this->makePublishedItem('First pack');
        $second = $this->makePublishedItem('Second pack', '300');
        $order = $this->makePlacedOrder([[$first, 1], [$second, 1]]);

        $older = $this->leaveReview($order, $first, 5);
        $newer = $this->leaveReview($order, $second, 4);

        $rows = $this->reviews->historyQuery($this->customer->id)->get();

        $this->assertSame([$newer->id, $older->id], $rows->pluck('id')->all());
        $this->assertSame(
            0,
            $this->reviews->historyQuery($this->makeSecondCustomer()->id)->count()
        );
    }

    public function test_a_posted_field_cannot_choose_the_customer_or_the_store(): void
    {
        $review = new Review([
            'rating' => 5,
            'body' => 'Mass assignment attempt.',
            'customer_id' => 999,
            'seller_id' => 999,
            'order_id' => 999,
            'item_id' => 999,
        ]);

        $this->assertNull($review->customer_id);
        $this->assertNull($review->seller_id);
        $this->assertNull($review->order_id);
        $this->assertNull($review->item_id);
        $this->assertSame(5, $review->rating);
    }

    /**
     * A review written the way SubmitReviewAction will write one: the rating
     * and body filled, every foreign key set explicitly from trusted state.
     */
    private function leaveReview(
        Order $order,
        Item $item,
        int $rating,
        ?User $customer = null,
    ): Review {
        $review = new Review([
            'rating' => $rating,
            'body' => 'Smoke review body, long enough to read like a real one.',
        ]);

        $review->customer_id = ($customer ?? $this->customer)->id;
        $review->seller_id = $order->seller_id;
        $review->order_id = $order->id;
        $review->item_id = $item->id;
        $review->save();

        return $review;
    }

    private function makeSecondCustomer(string $prefix = 'second'): User
    {
        return User::query()->create([
            'name' => 'Other Customer',
            'email' => 'review-'.$prefix.'-'.uniqid().'@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Customer,
            'is_active' => true,
        ]);
    }
}
