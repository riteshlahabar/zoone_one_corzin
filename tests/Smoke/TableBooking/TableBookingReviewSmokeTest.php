<?php

declare(strict_types=1);

namespace Tests\Smoke\TableBooking;

use App\Actions\Engagement\RatePurchaseAction;
use App\Actions\TableBooking\AcceptTableBookingAction;
use App\Actions\TableBooking\CancelTableBookingAction;
use App\Actions\TableBooking\RecordTableVisitAction;
use App\Actions\TableBooking\RejectTableBookingAction;
use App\Enums\ReviewSource;
use App\Enums\ReviewStatus;
use App\Enums\TableBookingStatus;
use App\Exceptions\ReviewBlockedException;
use App\Models\Review;
use App\Models\ReviewPrompt;
use App\Models\TableBooking;
use App\Models\User;
use App\Repositories\Contracts\ReviewRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Session;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Admin\Review\Livewire\ReviewList as AdminReviewList;
use Modules\Admin\Review\Livewire\ReviewModeration;
use Modules\Customer\Engagement\Livewire\ReviewPopup;
use Modules\Customer\Engagement\Livewire\ReviewsRatings;
use Modules\Customer\Store\Livewire\StoreProfile;
use Modules\Seller\Review\Livewire\ReviewList as SellerReviewList;
use Tests\Smoke\Concerns\MakesAnAdmin;
use Tests\TestCase;

/**
 * Owner, 22-12-2026: after a completed table booking the customer rates the
 * restaurant, once, from the popup, the booking pages or Reviews & Ratings.
 *
 *   php artisan test --filter=TableBookingReviewSmokeTest
 */
final class TableBookingReviewSmokeTest extends TestCase
{
    use MakesAnAdmin, RefreshDatabase, SetsUpARestaurant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpRestaurant();
    }

    public function test_a_completed_visit_is_owed_a_review_and_the_popup_asks_once_a_day(): void
    {
        $booking = $this->completed();

        $this->assertSame($booking->id, (int) ReviewPrompt::query()->sole()->table_booking_id);
        // Like the service booking form, booking a table is never interrupted.
        $this->actingAs($this->diner)->get(route('customer.table.book', ['id' => $this->store->id]))->assertOk()->assertDontSeeLivewire(ReviewPopup::class);
        $this->get(route('customer.bookings'))->assertOk()->assertSeeLivewire(ReviewPopup::class);
        $this->popup()->assertSet('due', true)->call('showDue')->assertSet('open', true)
            ->assertSee('How was your visit?')->assertSee('Table booking '.$booking->reference)->assertSee('Smoke Kitchen')
            ->call('later');

        // Shown today: not again until tomorrow.
        $this->popup()->assertSet('due', false);
        $this->travel(1)->days();
        $this->popup()->assertSet('due', true)->call('showDue')->assertSet('open', true)
            ->call('submit')->assertHasErrors('ratings.store')
            ->set('ratings.store', '5')->set('comments.store', 'Great biryani')->call('submit')
            ->assertHasNoErrors()->assertDispatched('purchase-reviewed');

        $review = Review::query()->sole();
        $this->assertSame([$booking->id, null, (int) $this->store->id, ReviewStatus::Published], [
            (int) $review->table_booking_id, $review->item_id, (int) $review->seller_id, $review->status,
        ]);
        $this->assertNotNull(ReviewPrompt::query()->sole()->closed_at);
        $this->travel(1)->days();
        $this->popup()->assertSet('due', false);
    }

    public function test_cancelled_rejected_no_show_and_unfinished_bookings_cannot_be_reviewed(): void
    {
        $cancelled = $this->book('2026-12-21 13:30');
        app(CancelTableBookingAction::class)->handle($cancelled);
        $rejected = app(RejectTableBookingAction::class)->handle($this->book('2026-12-21 19:00'), 'Kitchen closed');
        $noShow = app(AcceptTableBookingAction::class)->handle($this->book('2026-12-21 12:00'));
        $arrived = app(AcceptTableBookingAction::class)->handle($this->book('2026-12-21 12:00', 4));
        $this->travelTo($this->at('2026-12-21 13:00'));
        app(RecordTableVisitAction::class)->handle($noShow, TableBookingStatus::NoShow);
        app(RecordTableVisitAction::class)->handle($arrived, TableBookingStatus::Arrived);

        foreach ([$cancelled, $rejected, $noShow, $arrived] as $booking) {
            $this->assertRefused(fn () => $this->rate($booking, 5), $booking->refresh()->status->value);
            $this->popup()->dispatch('rate-purchase', source: 'table_booking', id: $booking->id)->assertSet('open', false);
            Livewire::actingAs($this->diner)->test(ReviewsRatings::class)
                ->call('startTableBookingReview', $booking->id)->assertSet('modalOpen', false);
            $this->actingAs($this->diner)->get(route('customer.table.show', ['id' => $booking->id]))->assertOk()->assertDontSee('Rate your visit');
        }

        $this->actingAs($this->diner)->get(route('customer.bookings'))->assertOk()->assertDontSee('Rate your visit');
        $this->assertSame(0, ReviewPrompt::query()->count());
        $this->assertSame(0, app(ReviewRepositoryContract::class)->pendingTableBookingsQuery((int) $this->diner->id)->count());
        $this->assertSame(0, Review::query()->count());
    }

    public function test_one_review_per_booking(): void
    {
        $booking = $this->completed();
        // A service booking's shop review with the same id holds "booking-ID": the table's key never collides.
        $serviceShopReview = new Review(['rating' => 5, 'body' => 'Service booking shop review']);
        $serviceShopReview->forceFill(['customer_id' => $this->diner->id, 'seller_id' => $this->store->id,
            'store_review_key' => "booking-{$booking->id}", 'status' => ReviewStatus::Published])->save();
        $this->rate($booking, 4);
        $this->assertSame("table_booking-{$booking->id}", Review::query()->where('table_booking_id', $booking->id)->sole()->store_review_key);
        $serviceShopReview->delete();

        $this->assertRefused(fn () => $this->rate($booking, 2), 'second');
        $this->popup()->dispatch('rate-purchase', source: 'table_booking', id: $booking->id)->assertSet('open', false);
        // The account page opens the review already written, to edit, instead of a new one.
        $review = Review::query()->sole();
        Livewire::actingAs($this->diner)->test(ReviewsRatings::class)->call('startTableBookingReview', $booking->id)
            ->assertSet('editingReviewId', (int) $review->id)->assertSet('reviewTableBookingId', null);
        $this->assertSame(1, Review::query()->count());
        $this->actingAs($this->diner)->get(route('customer.table.show', ['id' => $booking->id]))
            ->assertOk()->assertDontSee('Rate your visit')->assertSee('Reviewed');
    }

    public function test_another_customer_cannot_review_the_booking(): void
    {
        $booking = $this->completed();
        $stranger = $this->person('Ravi');

        $this->assertRefused(fn () => $this->rate($booking, 1, $stranger), 'stranger');
        $this->popup($stranger)->dispatch('rate-purchase', source: 'table_booking', id: $booking->id)->assertSet('open', false);
        Livewire::actingAs($stranger)->test(ReviewsRatings::class)->call('startTableBookingReview', $booking->id)->assertSet('modalOpen', false);
        Livewire::actingAs($stranger)->withQueryParams(['table_booking' => (string) $booking->id])
            ->test(ReviewsRatings::class)->assertSet('modalOpen', false);
        $this->actingAs($stranger)->get(route('customer.table.show', ['id' => $booking->id]))->assertNotFound();
        $this->assertSame(0, Review::query()->count());
        $this->assertSame(0, app(ReviewRepositoryContract::class)->pendingTableBookingsQuery((int) $stranger->id)->count());
    }

    public function test_the_booking_pages_offer_it_and_the_account_page_takes_it(): void
    {
        $booking = $this->completed();
        $this->actingAs($this->diner)->get(route('customer.table.show', ['id' => $booking->id]))->assertOk()->assertSee('Rate your visit');
        $this->get(route('customer.bookings'))->assertOk()->assertSee('Rate your visit');

        Livewire::actingAs($this->diner)->test(ReviewsRatings::class)->assertSee($booking->reference)->assertSee('Rate your visit')
            ->call('startTableBookingReview', $booking->id)->assertSet('modalOpen', true)
            ->set('rating', 5)->set('body', 'Warm welcome')->call('saveReview')->assertHasNoErrors()
            ->assertSee('Table booking '.$booking->reference)->assertSee('Warm welcome');

        $this->get(route('customer.table.show', ['id' => $booking->id]))->assertOk()->assertDontSee('Rate your visit')->assertSee('Reviewed');
        // "Reviewed · Edit" opens the review written.
        Livewire::actingAs($this->diner)->withQueryParams(['table_booking' => (string) $booking->id])
            ->test(ReviewsRatings::class)->assertSet('modalOpen', true)->assertSet('rating', 5);
    }

    public function test_it_counts_in_the_store_rating_and_shows_on_the_store_page(): void
    {
        $this->rate($this->completed(), 4);
        $reviews = app(ReviewRepositoryContract::class);

        $this->assertSame('4.0 (1 review)', $reviews->ratingForSeller((int) $this->store->id)->label());
        $this->assertSame('4.0', $reviews->shopRatingForSeller((int) $this->store->id)->stars());
        Livewire::test(StoreProfile::class, ['id' => $this->store->id])->call('showTab', 'reviews')
            ->assertSee('Lovely food')->assertSee('Verified visit');
    }

    public function test_the_seller_list_opens_it_and_the_admin_moderates_it(): void
    {
        $booking = $this->completed();
        $this->rate($booking, 2);
        $review = Review::query()->sole();
        // 1-3 stars wait for the admin: not counted, not shown to the store.
        $this->assertSame(ReviewStatus::Pending, $review->status);
        $this->assertTrue(app(ReviewRepositoryContract::class)->ratingForSeller((int) $this->store->id)->isUnrated());
        Livewire::actingAs($this->owner)->test(SellerReviewList::class)->assertDontSee('Lovely food');

        Livewire::actingAs($this->anAdmin())->test(AdminReviewList::class)->assertSee('Lovely food');
        Livewire::actingAs($this->anAdmin())->test(ReviewModeration::class, ['id' => $review->id])->call('publish')->assertHasNoErrors();
        $this->assertSame(ReviewStatus::Published, $review->fresh()->status);

        $this->actingAs($this->owner)->get(route('seller.review.index'))->assertOk()->assertSee('Lovely food');
        Livewire::actingAs($this->owner)->test(SellerReviewList::class)->assertSee('Lovely food')
            ->call('rowAction', 'view', (int) $review->id)
            ->assertRedirect(route('seller.table-booking.show', ['id' => $booking->id]));
        $this->get(route('seller.table-booking.show', ['id' => $booking->id]))->assertOk()->assertSee($booking->reference);
    }

    private function completed(): TableBooking
    {
        $booking = app(AcceptTableBookingAction::class)->handle($this->book('2026-12-21 12:00'));
        $this->travelTo($this->at('2026-12-21 13:00'));
        $visit = app(RecordTableVisitAction::class);
        $visit->handle($booking, TableBookingStatus::Arrived);

        return $visit->handle($booking->refresh(), TableBookingStatus::Completed);
    }

    private function popup(?User $customer = null): Testable
    {
        Session::flush();

        return Livewire::actingAs($customer ?? $this->diner)->test(ReviewPopup::class);
    }

    /** @return list<Review> */
    private function rate(TableBooking $booking, int $stars, ?User $customer = null): array
    {
        return app(RatePurchaseAction::class)->handle($customer ?? $this->diner, ReviewSource::TableBooking, $booking->id, [
            'store' => ['rating' => $stars, 'body' => 'Lovely food'],
        ]);
    }

    private function assertRefused(callable $attempt, string $case): void
    {
        try {
            $attempt();
            $this->fail("A review was accepted: {$case}.");
        } catch (ReviewBlockedException) {
            $this->addToAssertionCount(1);
        }
    }
}
