<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Engagement\SubmitBookingReviewAction;
use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Engagement\Livewire\ReviewPopup;
use Modules\Customer\Engagement\Livewire\ReviewsRatings;
use Modules\Customer\Service\Livewire\ServiceDetail;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Booking\Concerns\RecordsMoney;
use Tests\Smoke\Booking\Concerns\SetsBookingRules;
use Tests\Smoke\Concerns\ReadsAnExport;
use Tests\TestCase;

/**
 * Writing a review of a completed booking, and where customers read it.
 *
 *   php artisan test --filter=BookingReviewScreenSmokeTest
 */
final class BookingReviewScreenSmokeTest extends TestCase
{
    use BuildsAServiceProvider, ReadsAnExport, RecordsMoney, RefreshDatabase, SetsBookingRules;

    private const BODY = 'The kitchen has never looked better.';

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildServiceProvider('booking-review-screen');
    }

    private function page(array $query = [], ?User $as = null): Testable
    {
        return Livewire::actingAs($as ?? $this->customer)->withQueryParams($query)->test(ReviewsRatings::class);
    }

    private function reviewLink(Booking $booking): string
    {
        return route('customer.account.reviews', ['booking' => $booking->id]);
    }

    private function review(Booking $booking, int $stars = 5, string $body = self::BODY): Review
    {
        return app(SubmitBookingReviewAction::class)->handle($this->customer, (int) $booking->id, $stars, $body);
    }

    public function test_a_completed_booking_is_pending_and_reviewed_once(): void
    {
        $booking = $this->completedBooking();

        $this->page()
            ->assertSee('1 to review')->assertSee($booking->reference)
            ->call('startBookingReview', $booking->id)
            ->assertSet('modalOpen', true)->assertSet('reviewSubject', 'Deep Home Cleaning')
            ->set('rating', 5)->set('body', self::BODY)
            ->call('saveReview')
            ->assertHasNoErrors()->assertSet('modalOpen', false)
            ->assertSee('0 to review')->assertSee(self::BODY)->assertSee('Booking '.$booking->reference);

        $this->assertSame((int) $booking->id, (int) Review::query()->sole()->booking_id);
    }

    public function test_two_open_forms_save_one_review(): void
    {
        $booking = $this->completedBooking();
        $late = $this->page()->call('startBookingReview', $booking->id)->set('rating', 4)->set('body', self::BODY);
        $this->review($booking);

        $late->call('saveReview')->assertHasErrors('rating')->assertSee('already reviewed this booking');
        $this->assertSame(1, Review::query()->count());
    }

    public function test_each_field_has_its_own_message(): void
    {
        $booking = $this->completedBooking();

        $this->page()->call('startBookingReview', $booking->id)->set('body', 'short')->call('saveReview')
            ->assertHasErrors(['rating' => 'between', 'body' => 'min'])
            ->assertDispatched('crud-focus-invalid', field: 'rating')
            ->set('rating', 5)->set('body', str_repeat('a', 2001))->call('saveReview')
            ->assertHasNoErrors('rating')->assertHasErrors(['body' => 'max']);

        $this->assertSame(0, Review::query()->count());
    }

    public function test_the_form_does_not_open_for_a_booking_that_cannot_be_reviewed(): void
    {
        $upcoming = $this->confirmedBooking('13:00');
        $stranger = User::query()->create([
            'name' => 'Someone Else', 'email' => 'booking-screen-stranger@zooneone.test',
            'password' => 'password', 'role' => UserRole::Customer, 'is_active' => true,
        ]);

        foreach ([[$upcoming->id, $this->customer], [$this->completedBooking()->id, $stranger], [999999, $this->customer]] as [$id, $person]) {
            $this->page([], $person)->call('startBookingReview', $id)
                ->assertSet('modalOpen', false)->assertSet('reviewBookingId', null);
            $this->page(['booking' => (string) $id], $person)->assertSet('modalOpen', false);
        }
    }

    public function test_a_booking_cancelled_while_the_form_is_open_is_refused(): void
    {
        $booking = $this->completedBooking();
        $page = $this->page()->call('startBookingReview', $booking->id)->set('rating', 5)->set('body', self::BODY);
        $booking->forceFill(['status' => BookingStatus::Cancelled->value])->save();

        $page->call('saveReview')->assertHasErrors('rating');
        $this->assertSame(0, Review::query()->count());
    }

    public function test_the_booking_id_cannot_be_rewritten_from_the_browser(): void
    {
        $page = $this->page()->call('startBookingReview', $this->completedBooking()->id);

        $this->expectException(CannotUpdateLockedPropertyException::class);
        $page->set('reviewBookingId', 999);
    }

    public function test_the_booking_list_and_details_lead_to_the_form(): void
    {
        $booking = $this->completedBooking();
        $upcoming = $this->confirmedBooking('13:00');
        $this->actingAs($this->customer);

        foreach ([route('customer.bookings'), route('customer.booking', ['id' => $booking->id])] as $url) {
            $this->get($url)->assertOk()->assertSee('Rate & Review')->assertSee('Share your experience')
                ->assertSee("source: 'booking', id: {$booking->id} ", false)->assertDontSee("source: 'booking', id: {$upcoming->id} ", false);
        }
        $this->get(route('customer.booking', ['id' => $upcoming->id]))->assertDontSee('Rate & Review');
        $this->get($this->reviewLink($booking))->assertOk()->assertSee('rv-modal', false)->assertSee('Write a review');

        $this->review($booking);
        $this->get(route('customer.bookings'))->assertSee('Rate & Review'); // the shop is still to rate

        Livewire::actingAs($this->customer)->test(ReviewPopup::class)
            ->dispatch('rate-purchase', source: 'booking', id: $booking->id)
            ->assertSee('How was your service?')->set('ratings.store', '5')->call('submit')->assertHasNoErrors();
        $this->assertSame(2, $booking->reviews()->count());

        foreach ([route('customer.bookings'), route('customer.booking', ['id' => $booking->id])] as $url) {
            $this->get($url)->assertOk()->assertDontSee('Rate & Review')->assertDontSee('Share your experience')
                ->assertSee('Reviewed')->assertSee($this->reviewLink($booking), false);
        }
        $this->page(['booking' => (string) $booking->id])->assertSet('modalOpen', true)->assertSet('body', self::BODY)
            ->assertSee('Edit your review');
    }

    public function test_a_tampered_link_opens_the_page_without_a_form(): void
    {
        $this->actingAs($this->customer);

        foreach (['?booking=abc', '?booking=-1', '?booking[]=1', '?booking=99999999999999999999999', '?booking='] as $query) {
            $this->get(route('customer.account.reviews').$query)->assertOk()->assertDontSee('rv-starpick"', false);
        }
    }

    public function test_the_service_page_shows_this_services_reviews_average_and_count(): void
    {
        $this->review($this->completedBooking('09:00'), 5, 'Spotless <b>kitchen</b>, very polite team.');
        $this->review($this->completedBooking('13:00'), 2, 'Low one waiting for a check.');

        Livewire::test(ServiceDetail::class, ['id' => $this->service->id])
            ->assertSee('Reviews (1)')
            ->set('tab', 'reviews')
            ->assertSee('Spotless <b>kitchen</b>, very polite team.')
            ->assertSee('5.0 (1 review)')->assertSee('Verified booking')
            ->assertDontSee('Low one waiting for a check.')
            ->assertDontSee('Asha Customer');
    }

    public function test_a_service_without_reviews_says_so(): void
    {
        Livewire::test(ServiceDetail::class, ['id' => $this->service->id])->set('tab', 'reviews')
            ->assertSee('Reviews (0)')->assertSee('Be the first to review Deep Home Cleaning after your booking is completed.');
    }

    public function test_my_reviews_export_names_the_booking(): void
    {
        $booking = $this->completedBooking();
        $this->review($booking);

        $this->assertStringContainsString($booking->reference, $this->csvFrom($this->page()->call('export', 'csv')));
    }
}
