<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Booking\ApproveRescheduleAction;
use App\Actions\Booking\CancelBookingAction;
use App\Actions\Booking\ProviderCancelBookingAction;
use App\Actions\Booking\RequestRescheduleAction;
use App\Booking\BookingChangeGate;
use App\Booking\BookingRules;
use App\Booking\SlotCalendar;
use App\Enums\BookingStatus;
use App\Exceptions\BookingBlockedException;
use App\Exceptions\BookingTransitionDeniedException;
use App\Repositories\Contracts\SellerBookingRuleRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Booking\Concerns\SetsBookingRules;
use Tests\TestCase;

/**
 * Per-seller booking rules, enforced in the Actions: each cutoff boundary,
 * the reschedule limit, provider cancel on/off and its ownership floor.
 *
 *   php artisan test --testsuite=Smoke --filter=BookingRulesDomainSmokeTest
 */
final class BookingRulesDomainSmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use RefreshDatabase;
    use SetsBookingRules;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildServiceProvider('booking-rules');
    }

    public function test_a_store_without_a_row_gets_the_defaults(): void
    {
        $rules = app(SellerBookingRuleRepositoryContract::class)->forSeller($this->store->id);

        $this->assertEquals(BookingRules::defaults(), $rules);
        $this->assertSame([2, 2, 2, true], [$rules->cancelCutoffHours, $rules->rescheduleCutoffHours, $rules->maxReschedules, $rules->providerCanCancel]);
    }

    public function test_every_cancel_cutoff_closes_exactly_at_its_boundary(): void
    {
        $booking = $this->confirmedBooking();
        $gate = app(BookingChangeGate::class);

        foreach ([1, 2, 4, 12, 24] as $hours) {
            $this->rules(cancel: $hours);

            $this->minutesBefore($booking, $hours * 60 + 1);
            $this->assertTrue($gate->cancel($booking)->allowed, "{$hours}h: one minute early is open");

            $this->minutesBefore($booking, $hours * 60);
            $verdict = $gate->cancel($booking);
            $this->assertFalse($verdict->allowed, "{$hours}h: the boundary is closed");
            $this->assertSame(BookingChangeGate::CANCEL_CLOSED, $verdict->notice);
        }

        $this->rules(cancel: 0);
        $this->minutesBefore($booking, 1);
        $this->assertTrue($gate->cancel($booking)->allowed, 'no cutoff: open until the job starts');
    }

    public function test_the_cancel_action_refuses_inside_the_cutoff(): void
    {
        $booking = $this->confirmedBooking();
        $this->rules(cancel: 4);
        $this->minutesBefore($booking, 4 * 60);

        try {
            app(CancelBookingAction::class)->handle($booking, 'Changed my mind');
            $this->fail('Cancel inside the cutoff must be refused.');
        } catch (BookingBlockedException $e) {
            $this->assertSame(BookingChangeGate::CANCEL_CLOSED, $e->getMessage());
        }

        $this->minutesBefore($booking, 4 * 60 + 1);
        app(CancelBookingAction::class)->handle($booking, 'Changed my mind');
        $this->assertSame(BookingStatus::Cancelled, $booking->refresh()->status);
    }

    public function test_every_reschedule_cutoff_closes_exactly_at_its_boundary(): void
    {
        $booking = $this->confirmedBooking();
        $gate = app(BookingChangeGate::class);

        foreach ([1, 2, 4, 12, 24] as $hours) {
            $this->rules(reschedule: $hours);

            $this->minutesBefore($booking, $hours * 60 + 1);
            $this->assertTrue($gate->reschedule($booking)->allowed, "{$hours}h: one minute early is open");

            $this->minutesBefore($booking, $hours * 60);
            $this->assertSame(BookingChangeGate::RESCHEDULE_CLOSED, $gate->reschedule($booking)->notice);
        }

        $this->rules(reschedule: 12);
        $this->minutesBefore($booking, 12 * 60);
        $this->expectException(BookingBlockedException::class);
        $this->expectExceptionMessage(BookingChangeGate::RESCHEDULE_CLOSED);
        app(RequestRescheduleAction::class)->handle($booking, $this->tomorrowAt('17:00'), 'Not at home');
    }

    public function test_the_reschedule_limit_counts_approved_and_pending(): void
    {
        $this->rules(max: 2);
        $booking = $this->confirmedBooking();
        $request = app(RequestRescheduleAction::class);
        $approve = app(ApproveRescheduleAction::class);
        $gate = app(BookingChangeGate::class);

        $booking = $approve->handle($request->handle($booking, $this->tomorrowAt('13:00'), 'Not at home'));
        $booking = $request->handle($booking, $this->tomorrowAt('17:00'), 'Still busy');
        $this->assertSame(2, $gate->reschedulesUsed($booking));

        // A new request replaces the pending one, so it does not use more.
        $booking = $request->handle($booking, $this->tomorrowAt('09:00'), 'Earlier please');
        $booking = $approve->handle($booking);
        $this->assertSame(2, $gate->reschedulesUsed($booking));
        $this->assertSame(BookingChangeGate::RESCHEDULE_LIMIT, $gate->reschedule($booking)->notice);

        $this->expectException(BookingBlockedException::class);
        $this->expectExceptionMessage(BookingChangeGate::RESCHEDULE_LIMIT);
        $request->handle($booking, $this->tomorrowAt('13:00'), 'Once more');
    }

    public function test_zero_reschedules_turns_rescheduling_off(): void
    {
        $this->rules(max: 0);
        $booking = $this->confirmedBooking();

        $this->assertSame(BookingChangeGate::RESCHEDULE_LIMIT, app(BookingChangeGate::class)->reschedule($booking)->notice);
        $this->expectException(BookingBlockedException::class);
        app(RequestRescheduleAction::class)->handle($booking, $this->tomorrowAt('17:00'), 'Not at home');
    }

    public function test_the_provider_cancels_a_confirmed_booking_and_the_slot_frees(): void
    {
        $booking = $this->confirmedBooking('13:00');
        $calendar = app(SlotCalendar::class);
        $max = (int) $booking->duration_max_minutes;
        $this->assertFalse($calendar->isFree($this->store->id, $this->tomorrowAt('13:00'), $max));

        $booking = app(ProviderCancelBookingAction::class)->handle($booking, $this->store->id, 'Our technician is unwell');

        $this->assertSame(BookingStatus::Cancelled, $booking->status);
        $this->assertSame('Our technician is unwell', $booking->status_reason);
        $this->assertTrue($booking->cancelledByProvider());
        $this->assertSame('Cancelled by provider', $booking->statusLabel());
        $this->assertDatabaseHas('booking_events', ['booking_id' => $booking->id, 'kind' => 'provider_cancelled', 'actor' => 'provider']);
        $this->assertTrue($calendar->isFree($this->store->id, $this->tomorrowAt('13:00'), $max));
    }

    public function test_provider_cancel_is_refused_when_off_unconfirmed_or_not_owned(): void
    {
        $cancel = app(ProviderCancelBookingAction::class);
        $booking = $this->confirmedBooking();

        foreach (['short' => 'Busy', 'long' => str_repeat('x', 501)] as $reason) {
            $this->assertRefused(fn () => $cancel->handle($booking, $this->store->id, $reason));
        }
        $this->assertRefused(fn () => $cancel->handle($booking, $this->store->id + 999, 'Not my booking at all'));

        $this->rules(providerCancel: false);
        $this->assertRefused(fn () => $cancel->handle($booking, $this->store->id, 'Our technician is unwell'));

        $this->rules(providerCancel: true);
        $booking->forceFill(['status' => BookingStatus::InProgress->value])->save();
        $this->assertRefused(fn () => $cancel->handle($booking, $this->store->id, 'Our technician is unwell'));

        $this->assertSame(BookingStatus::InProgress, $booking->refresh()->status);
    }

    private function assertRefused(callable $attempt): void
    {
        try {
            $attempt();
            $this->fail('Expected the provider cancel to be refused.');
        } catch (BookingTransitionDeniedException) {
            $this->addToAssertionCount(1);
        }
    }
}
