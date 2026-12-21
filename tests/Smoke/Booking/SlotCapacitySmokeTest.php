<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Booking\AnswerBookingProposalAction;
use App\Actions\Booking\ApproveRescheduleAction;
use App\Actions\Booking\CancelBookingAction;
use App\Actions\Booking\ConfirmBookingAction;
use App\Actions\Booking\Data\PlaceBookingData;
use App\Actions\Booking\PlaceBookingAction;
use App\Actions\Booking\ProposeBookingChangeAction;
use App\Actions\Booking\RequestRescheduleAction;
use App\Booking\RunningJobs;
use App\Booking\SlotCalendar;
use App\Enums\BookingStatus;
use App\Enums\ServiceLocation;
use App\Exceptions\BookingBlockedException;
use App\Exceptions\BookingTransitionDeniedException;
use App\Models\Booking;
use App\Models\ProviderSlot;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\TestCase;

/**
 * Capacity is how many jobs run at the same moment, not how many touch the
 * window. A slot every hour from 09:00 to 17:00; Basic takes 2 hours here.
 *
 *   php artisan test --filter=SlotCapacitySmokeTest
 */
final class SlotCapacitySmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildServiceProvider('capacity');
        $this->basic->forceFill(['duration_max_minutes' => 120])->save();
        ProviderSlot::query()->delete();

        foreach (range(9, 17) as $hour) {
            ProviderSlot::query()->create([
                'seller_id' => $this->store->id, 'weekday' => $this->at('09:00')->isoWeekday(),
                'starts_at' => sprintf('%02d:00:00', $hour), 'capacity' => 2,
            ]);
        }
    }

    public function test_the_peak_counts_jobs_running_together(): void
    {
        // [jobs, window, peak]
        $cases = [
            'none' => [[], [10, 12], 0],
            'back to back' => [[[9, 11], [11, 13]], [10, 12], 1],
            'ends as it starts' => [[[8, 10], [12, 14]], [10, 12], 0],
            'nested' => [[[9, 17], [10, 12]], [9, 17], 2],
            'staggered' => [[[9, 12], [10, 13], [11, 14]], [9, 14], 3],
            'staggered, two at once' => [[[9, 11], [10, 12], [11, 13]], [9, 13], 2],
            'same time' => [[[9, 11], [9, 11], [9, 11]], [10, 11], 3],
        ];

        foreach ($cases as $name => [$jobs, [$from, $to], $peak]) {
            $this->assertSame($peak, $this->jobs($jobs)->peak($from, $to), $name);
            // Free means the peak is below the capacity, for 1, 2 and 3.
            foreach ([1, 2, 3] as $capacity) {
                $this->assertSame($peak < $capacity, $this->jobs($jobs)->hasRoom($from, $to, $capacity), "{$name}, capacity {$capacity}");
            }
        }
    }

    public function test_the_smaller_capacity_decides_where_two_slots_overlap(): void
    {
        $this->assertFalse($this->jobs([[9, 11, 1]])->hasRoom(10, 12, 3), 'pushed onto a slot for one');
        $this->assertTrue($this->jobs([[9, 11, 1]])->hasRoom(11, 13, 3), 'after it');
        $this->assertTrue($this->jobs([[9, 11, 2], [11, 13, 2]])->hasRoom(10, 12, 3));
        $this->assertFalse($this->jobs([[9, 13, 2], [11, 13, 3]])->hasRoom(10, 12, 3));
    }

    public function test_a_job_respects_the_capacity_of_every_slot_it_runs_into(): void
    {
        $slots = [['from' => 9, 'to' => 10, 'capacity' => 2], ['from' => 10, 'to' => 11, 'capacity' => 1]];
        $one = new RunningJobs([['from' => 9, 'to' => 12, 'capacity' => 2]], $slots);

        $this->assertFalse($one->hasRoom(9, 12, 2), 'both would run at 10, a slot for one');
        $this->assertTrue($one->hasRoom(9, 10, 2), 'over before 10');
    }

    public function test_back_to_back_jobs_leave_the_second_place_free(): void
    {
        $this->book('09:00');
        $this->book('11:00');

        $this->assertSame(BookingStatus::AwaitingProvider, $this->book('10:00')->status);
        // 10:00 now runs beside both, so nothing more starts from 09:00 to 11:00.
        $this->assertSame(['12:00', '13:00', '14:00', '15:00', '16:00', '17:00'], $this->free());
    }

    public function test_two_customers_share_a_time_and_the_third_cannot(): void
    {
        $this->book('10:00');
        $this->book('10:00');
        $this->assertBlocked(fn () => $this->book('10:00'));
        $this->assertBlocked(fn () => $this->book('11:00'));
    }

    public function test_a_stopped_or_unpaid_booking_gives_its_place_back(): void
    {
        ProviderSlot::query()->update(['capacity' => 1]);
        $booking = $this->book('10:00');
        $this->assertNotContains('10:00', $this->free());
        app(CancelBookingAction::class)->handle($booking, 'My plans have changed');
        $this->assertContains('10:00', $this->free());

        $unpaid = $this->book('10:00');
        $unpaid->forceFill(['status' => BookingStatus::PendingPayment->value])->save();
        $this->assertNotContains('10:00', $this->free(), 'held while it may be paid');
        $unpaid->forceFill(['created_at' => now()->subMinutes(31)])->save();
        $this->artisan('payments:cancel-unpaid');
        $this->assertContains('10:00', $this->free());
    }

    public function test_a_stopped_booking_cannot_take_its_place_again_from_an_old_page(): void
    {
        ProviderSlot::query()->update(['capacity' => 1]);
        $old = $this->book('10:00');
        app(CancelBookingAction::class)->handle(Booking::query()->findOrFail($old->id), 'My plans have changed');
        $this->book('10:00');

        try {
            app(ConfirmBookingAction::class)->handle($old);
            $this->fail('A cancelled booking was confirmed.');
        } catch (BookingTransitionDeniedException) {
            $this->assertSame(BookingStatus::Cancelled, $old->refresh()->status);
        }
    }

    public function test_moving_a_booking_follows_the_same_rule(): void
    {
        $this->book('09:00');
        $this->book('11:00');
        $moved = $this->book('14:00');
        app(ConfirmBookingAction::class)->handle($moved);

        // 10:00 has one place left beside each neighbour.
        app(RequestRescheduleAction::class)->handle($moved->refresh(), $this->at('10:00'), 'Personal schedule changed');
        $this->assertTrue($this->at('10:00')->equalTo(app(ApproveRescheduleAction::class)->handle($moved)->starts_at));

        $other = $this->book('15:00');
        $this->assertBlocked(fn () => app(ProposeBookingChangeAction::class)->handle($other, $this->at('10:00'), null, null));
        app(ProposeBookingChangeAction::class)->handle($other, $this->at('12:00'), null, null);
        $this->book('12:00');
        // The proposed time held no place, so it is checked again on accepting.
        $this->assertBlocked(fn () => app(AnswerBookingProposalAction::class)->accept($other->refresh()));
    }

    public function test_a_withdrawn_reschedule_request_is_not_approved_from_an_old_page(): void
    {
        $booking = $this->book('10:00');
        app(ConfirmBookingAction::class)->handle($booking);
        app(RequestRescheduleAction::class)->handle($booking->refresh(), $this->at('14:00'), 'Personal schedule changed');
        $old = Booking::query()->findOrFail($booking->id);
        app(CancelBookingAction::class)->handle($booking->refresh(), 'My plans have changed');

        $this->assertBlocked(fn () => app(ApproveRescheduleAction::class)->handle($old));
        $this->assertTrue($this->at('10:00')->equalTo($booking->refresh()->starts_at));
    }

    /** @param list<array{0: int, 1: int, 2?: int}> $jobs */
    private function jobs(array $jobs): RunningJobs
    {
        return new RunningJobs(array_map(fn (array $j): array => ['from' => $j[0], 'to' => $j[1], 'capacity' => $j[2] ?? null], $jobs));
    }

    private function book(string $time): Booking
    {
        return app(PlaceBookingAction::class)->handle(new PlaceBookingData(
            customerId: $this->customer->id,
            serviceId: $this->service->id,
            packageId: $this->basic->id,
            location: ServiceLocation::AtCustomer,
            addressId: $this->home->id,
            startsAt: $this->at($time),
        ));
    }

    /** @return list<string> */
    private function free(): array
    {
        return array_column(app(SlotCalendar::class)->freeSlotsOn($this->store->id, $this->at('09:00'), 120), 'time');
    }

    private function assertBlocked(callable $attempt): void
    {
        try {
            $attempt();
        } catch (BookingBlockedException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('It was allowed past the capacity.');
    }

    /** Three days ahead, so the customer's change cutoff is not in the way. */
    private function at(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse(IstDate::today()->addDays(3)->format('Y-m-d').' '.$time, IstDate::TIMEZONE);
    }
}
