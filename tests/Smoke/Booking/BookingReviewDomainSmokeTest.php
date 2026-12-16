<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Engagement\SubmitBookingReviewAction;
use App\Actions\Review\HideReviewAction;
use App\Enums\BookingStatus;
use App\Enums\ReviewHideReason;
use App\Enums\ReviewStatus;
use App\Enums\UserRole;
use App\Exceptions\ReviewBlockedException;
use App\Models\Booking;
use App\Models\Review;
use App\Models\User;
use App\Repositories\Contracts\ReviewRepositoryContract;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Booking\Concerns\RecordsMoney;
use Tests\Smoke\Booking\Concerns\SetsBookingRules;
use Tests\TestCase;

/**
 * Owner, 16-12-2026: a customer can review a service after the booking is
 * completed. One review per booking, by its own customer only.
 *
 *   php artisan test --filter=BookingReviewDomainSmokeTest
 */
final class BookingReviewDomainSmokeTest extends TestCase
{
    use BuildsAServiceProvider, RecordsMoney, RefreshDatabase, SetsBookingRules;

    private ReviewRepositoryContract $reviews;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildServiceProvider('booking-review');
        $this->reviews = app(ReviewRepositoryContract::class);
    }

    private function submit(Booking $booking, int $stars = 5, ?User $as = null): Review
    {
        return app(SubmitBookingReviewAction::class)
            ->handle($as ?? $this->customer, (int) $booking->id, $stars, 'The kitchen has never looked better.');
    }

    private function assertRefused(Booking $booking, ?User $as = null): void
    {
        $before = Review::query()->count();

        try {
            $this->submit($booking, 5, $as);
            $this->fail('The review should have been refused.');
        } catch (ReviewBlockedException) {
            $this->assertSame($before, Review::query()->count());
        }
    }

    public function test_the_review_is_filed_against_the_booked_service_and_its_store(): void
    {
        $booking = $this->completedBooking();
        $review = $this->submit($booking)->fresh();

        $this->assertSame((int) $booking->id, (int) $review->booking_id);
        $this->assertNull($review->order_id);
        // The booked package belongs to its service.
        $this->assertSame((int) $this->basic->id, (int) $booking->package_item_id);
        $this->assertSame((int) $this->service->id, (int) $review->item_id);
        $this->assertSame((int) $this->store->id, (int) $review->seller_id);
        $this->assertSame((int) $this->customer->id, (int) $review->customer_id);
    }

    public function test_a_booking_takes_one_review(): void
    {
        $booking = $this->completedBooking();
        $this->submit($booking);

        $this->assertRefused($booking);
    }

    public function test_the_database_refuses_a_second_review_that_raced_past_the_check(): void
    {
        $first = $this->submit($this->completedBooking());

        $this->expectException(UniqueConstraintViolationException::class);
        $first->replicate()->save();
    }

    public function test_two_bookings_of_one_service_take_a_review_each(): void
    {
        $this->submit($this->completedBooking('09:00'), 5);
        $this->submit($this->completedBooking('13:00'), 4);

        $this->assertSame(2, $this->reviews->ratingForItem((int) $this->service->id)->count);
    }

    public function test_another_customers_booking_is_refused(): void
    {
        $stranger = User::query()->create([
            'name' => 'Someone Else', 'email' => 'booking-review-stranger@zooneone.test',
            'password' => 'password', 'role' => UserRole::Customer, 'is_active' => true,
        ]);

        $this->assertRefused($this->completedBooking(), $stranger);
        $this->assertSame(0, $this->reviews->pendingBookingsQuery((int) $stranger->id)->count());
    }

    public function test_every_status_but_completed_is_refused(): void
    {
        $booking = $this->completedBooking();

        foreach (BookingStatus::cases() as $status) {
            if ($status !== BookingStatus::Completed) {
                $booking->forceFill(['status' => $status->value])->save();
                $this->assertRefused($booking);
                $this->assertSame(0, $this->reviews->pendingBookingsQuery((int) $this->customer->id)->count(), $status->value);
            }
        }
    }

    public function test_the_pending_list_holds_completed_bookings_without_a_review(): void
    {
        $booking = $this->completedBooking();
        $this->confirmedBooking('13:00');

        $pending = $this->reviews->pendingBookingsQuery((int) $this->customer->id);
        $this->assertSame([(int) $booking->id], $pending->pluck('id')->map(intval(...))->all());

        $this->submit($booking, 1); // waiting for an admin, but written
        $this->assertSame(0, $this->reviews->pendingBookingsQuery((int) $this->customer->id)->count());
    }

    public function test_four_stars_go_live_and_count_while_low_ones_wait(): void
    {
        $this->assertSame(ReviewStatus::Published, $this->submit($this->completedBooking('09:00'), 4)->status);
        $this->assertSame(ReviewStatus::Pending, $this->submit($this->completedBooking('13:00'), 1)->status);

        $this->assertSame('4.0 (1 review)', $this->reviews->ratingForItem((int) $this->service->id)->label());
        $this->assertSame('4.0 (1 review)', $this->reviews->ratingForSeller((int) $this->store->id)->label());
    }

    public function test_the_averages_follow_publishing_and_hiding(): void
    {
        $this->submit($this->completedBooking('09:00'), 5);
        $second = $this->submit($this->completedBooking('13:00'), 4);
        $this->assertSame('4.5 (2 reviews)', $this->reviews->ratingForSeller((int) $this->store->id)->label());
        $this->assertSame('4.5 (2 reviews)', $this->reviews->ratingForItem((int) $this->service->id)->label());

        app(HideReviewAction::class)->handle($second, ReviewHideReason::Spam, $this->customer);
        $this->assertSame('5.0 (1 review)', $this->reviews->ratingForSeller((int) $this->store->id)->label());
        $this->assertSame('5.0 (1 review)', $this->reviews->ratingForItem((int) $this->service->id)->label());
    }

    public function test_a_reviewed_booking_cannot_be_deleted(): void
    {
        $booking = $this->completedBooking();
        $this->submit($booking);
        $booking->events()->delete();

        $this->expectException(QueryException::class);
        $booking->delete();
    }

    public function test_a_completed_booking_invites_a_review_until_there_is_one(): void
    {
        $booking = $this->completedBooking();
        $this->assertStringContainsString('Share your experience', $booking->fresh()->customerHint());

        $this->submit($booking);
        $this->assertSame(BookingStatus::Completed->hint(), $booking->fresh()->customerHint());
        $this->assertStringNotContainsString('Share your experience', $this->confirmedBooking('13:00')->customerHint());
    }
}
