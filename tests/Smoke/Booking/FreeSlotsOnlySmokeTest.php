<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Booking\Data\PlaceBookingData;
use App\Actions\Booking\PlaceBookingAction;
use App\Booking\SlotCalendar;
use App\Enums\BookingDayState;
use App\Enums\ServiceLocation;
use App\Models\Booking;
use App\Models\ProviderSlot;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\Customer\Service\Livewire\BookingSlot;
use Modules\Customer\Service\Livewire\ServiceDetail;
use Modules\Customer\Service\Support\BookingDraft;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\TestCase;

/**
 * Customers see only the times they can take, and a date with none left says
 * Full. The provider has 09:00, 13:00 and 17:00 daily, one job each; Basic
 * takes up to 3 hours and Premium up to 5.
 *
 *   php artisan test --filter=FreeSlotsOnlySmokeTest
 */
final class FreeSlotsOnlySmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use RefreshDatabase;

    private CarbonImmutable $day;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildServiceProvider('free-slots');
        $this->travelTo(CarbonImmutable::parse(IstDate::today()->format('Y-m').'-10 07:00', IstDate::TIMEZONE));
        $this->day = IstDate::today()->addDay();
        $this->actingAs($this->customer);
        app(BookingDraft::class)->merge($this->service->id, [
            'package_id' => $this->basic->id, 'location' => ServiceLocation::AtCustomer->value, 'address_id' => $this->home->id,
        ]);
    }

    public function test_a_taken_slot_is_not_listed_on_either_page(): void
    {
        $this->book('13:00');

        Livewire::test(BookingSlot::class, ['id' => $this->service->id])
            ->call('pickDate', $this->date())
            ->assertSee('09:00 AM')->assertDontSee('01:00 PM')->assertSee('05:00 PM');

        Livewire::test(ServiceDetail::class, ['id' => $this->service->id])
            ->set('date', $this->date())
            ->assertSee('09:00 AM')->assertDontSee('01:00 PM')->assertSee('05:00 PM');
    }

    public function test_a_slot_stays_until_its_capacity_is_used(): void
    {
        ProviderSlot::query()->update(['capacity' => 2]);
        $this->book('13:00');
        $this->assertSame(['09:00', '13:00', '17:00'], $this->free(180));

        $this->book('13:00');
        $this->assertSame(['09:00', '17:00'], $this->free(180));
    }

    public function test_a_long_job_takes_every_slot_it_overlaps(): void
    {
        $this->book('09:00', $this->deep->id);

        $this->assertSame(['17:00'], $this->free(180));
    }

    public function test_a_booking_being_moved_does_not_stand_in_its_own_way(): void
    {
        $booking = $this->book('09:00');

        $this->assertSame(['13:00', '17:00'], $this->free(180));
        $this->assertSame(['09:00', '13:00', '17:00'], $this->free(180, $booking->id));
    }

    public function test_a_day_with_every_slot_taken_is_full_and_cannot_be_picked(): void
    {
        $this->fillTheDay();
        $this->assertSame(BookingDayState::Full, $this->state(180));

        Livewire::test(BookingSlot::class, ['id' => $this->service->id])
            ->assertSeeHtml('<small>Full</small>')
            ->call('pickDate', $this->date())
            ->assertSet('date', '')
            ->assertHasErrors('date')
            ->assertSee('No free time on this day. Try another date.');

        Livewire::test(ServiceDetail::class, ['id' => $this->service->id])
            ->set('date', $this->date())
            ->assertSee('No free time on this day. Try another date.');
    }

    public function test_full_depends_on_the_length_of_the_job(): void
    {
        // 09:00–12:00 and 17:00–20:00 are taken: 13:00 fits 3 hours, not 5.
        $this->book('09:00');
        $this->book('17:00');

        $this->assertSame(BookingDayState::Open, $this->state(180));
        $this->assertSame(BookingDayState::Full, $this->state(300));
    }

    public function test_a_day_without_slots_is_closed(): void
    {
        ProviderSlot::query()->where('weekday', $this->day->isoWeekday())->delete();

        $this->assertSame(BookingDayState::Closed, $this->state(180));
    }

    public function test_the_calendar_takes_three_queries_for_a_month(): void
    {
        $this->fillTheDay();
        DB::flushQueryLog();
        DB::enableQueryLog();
        app(SlotCalendar::class)->dayStates($this->store->id, $this->day->startOfMonth(), $this->day->endOfMonth()->startOfDay(), 180);

        $this->assertCount(3, DB::getQueryLog());
    }

    public function test_a_chosen_time_that_was_taken_is_cleared_with_a_message(): void
    {
        $slot = Livewire::test(BookingSlot::class, ['id' => $this->service->id])
            ->call('pickDate', $this->date())->call('pickTime', '13:00')->assertSet('time', '13:00');
        $card = Livewire::test(ServiceDetail::class, ['id' => $this->service->id])
            ->set('date', $this->date())->call('selectSlot', '13:00')->assertSet('time', '13:00');
        $this->book('13:00');

        $slot->call('continue')->assertSet('time', '')->assertNoRedirect()->assertSee('That slot was just taken. Please pick another.');
        $card->call('bookNow')->assertSet('time', '')->assertNoRedirect()->assertSee('That slot was just taken. Please pick another.')
            ->call('selectSlot', '17:00')->assertHasNoErrors()->assertSet('time', '17:00');
    }

    private function book(string $time, ?int $packageId = null): Booking
    {
        return app(PlaceBookingAction::class)->handle(new PlaceBookingData(
            customerId: $this->customer->id,
            serviceId: $this->service->id,
            packageId: $packageId ?? $this->basic->id,
            location: ServiceLocation::AtCustomer,
            addressId: $this->home->id,
            startsAt: CarbonImmutable::parse($this->date().' '.$time, IstDate::TIMEZONE),
        ));
    }

    private function fillTheDay(): void
    {
        foreach (['09:00', '13:00', '17:00'] as $time) {
            $this->book($time);
        }
    }

    /** @return list<string> */
    private function free(int $minutes, ?int $ignoreBookingId = null): array
    {
        return array_column(app(SlotCalendar::class)->freeSlotsOn($this->store->id, $this->day, $minutes, $ignoreBookingId), 'time');
    }

    private function state(int $minutes): BookingDayState
    {
        return app(SlotCalendar::class)->dayStates($this->store->id, $this->day, $this->day, $minutes)[$this->date()];
    }

    private function date(): string
    {
        return $this->day->format('Y-m-d');
    }
}
