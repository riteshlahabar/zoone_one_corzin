<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Booking\AddProviderSlotAction;
use App\Actions\Booking\Data\PlaceBookingData;
use App\Actions\Booking\PlaceBookingAction;
use App\Actions\Booking\UpdateProviderSlotAction;
use App\Booking\SlotResolver;
use App\Enums\ServiceLocation;
use App\Exceptions\BookingBlockedException;
use App\Models\Booking;
use App\Models\ProviderSlot;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Booking\Livewire\SlotSchedule;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\TestCase;

/**
 * A date is planned once, slots never overlap, and a booked slot keeps its
 * time and enough capacity.
 *
 *   php artisan test --filter=SlotScheduleRulesSmokeTest
 */
final class SlotScheduleRulesSmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use RefreshDatabase;

    private CarbonImmutable $day;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildServiceProvider('slot-rules');
        ProviderSlot::query()->delete();
        $this->day = IstDate::today()->addDay();
        $this->actingAs($this->owner);
    }

    public function test_a_date_with_slots_is_skipped_and_never_picked(): void
    {
        $this->addSlot('09:00');
        $taken = $this->day->format('Y-m-d');
        $free = $this->day->addDay()->format('Y-m-d');

        Livewire::test(SlotSchedule::class)
            ->set('form.from', '')->set('form.to', '')
            ->call('pickDate', $taken)
            ->assertSet('form.from', '')->assertSet('selected', $taken)
            ->set('form.from', $taken)->set('form.to', $taken)
            ->assertSee('You already created slots for '.IstDate::date($this->day))
            ->call('create')->assertHasErrors(['form.from'])
            ->set('form.to', $free)->set('form.to_time', '11:00')
            ->call('create')->assertHasNoErrors();

        $this->assertSame(['09:00'], $this->starts($this->day));
        $this->assertSame(['09:00', '10:00'], $this->starts($this->day->addDay()));
    }

    public function test_a_repeating_plan_skips_the_weekday_of_a_dated_slot(): void
    {
        $this->addSlot('09:00');

        Livewire::test(SlotSchedule::class)
            ->set('form.from', $this->day->format('Y-m-d'))->set('form.weekly', true)
            ->set('form.days', range(1, 7))->set('form.to_time', '10:00')
            ->call('create')->assertHasNoErrors();

        $this->assertSame(6, ProviderSlot::query()->whereNull('slot_date')->count());
        $this->assertFalse(ProviderSlot::query()->whereNull('slot_date')->where('weekday', $this->day->isoWeekday())->exists());
    }

    public function test_an_added_or_moved_slot_may_touch_but_not_overlap(): void
    {
        $this->addSlot('09:00');
        $slot = $this->addSlot('10:00');
        $this->assertBlocked('time', fn () => $this->addSlot('10:30'));
        $this->assertBlocked('time', fn () => $this->edit($slot, '09:30', 1));
        $this->edit($slot, '11:00', 1);

        $this->assertSame(['09:00', '11:00'], $this->starts($this->day));
    }

    public function test_a_booked_slot_shows_its_booking_and_keeps_its_time_and_capacity(): void
    {
        $slot = $this->addSlot('09:00', 2);
        $next = $this->addSlot('10:00');
        $first = $this->book();

        // Three hours at most, so a second job also needs a place in the 10:00 slot.
        $this->assertBlocked('slot', fn () => $this->book());
        $this->edit($next, '10:00', 2);
        $this->book();

        $this->assertBlocked('slot', fn () => $this->edit($slot, '12:00', 2));
        $this->assertBlocked('capacity', fn () => $this->edit($slot, '09:00', 1));
        $this->assertBlocked('capacity', fn () => $this->edit($next, '10:00', 1));

        Livewire::test(SlotSchedule::class)->call('openDate', $this->day->format('Y-m-d'))
            ->assertSee('2 of 2 booked')->assertDontSee('2 of 1 booked')
            ->assertSee(route('seller.booking.show', ['id' => $first->id]));
    }

    public function test_another_stores_slot_is_not_found(): void
    {
        $slot = $this->addSlot('09:00');

        $this->assertBlocked('slot', fn () => app(UpdateProviderSlotAction::class)
            ->handle($this->store->id + 1, $slot->id, $this->day, false, '10:00', 1));
    }

    private function addSlot(string $time, int $capacity = 1): ProviderSlot
    {
        return app(AddProviderSlotAction::class)->handle($this->store->id, $this->day, $time, 60, $capacity);
    }

    private function edit(ProviderSlot $slot, string $time, int $capacity): void
    {
        app(UpdateProviderSlotAction::class)->handle($this->store->id, $slot->id, $this->day, false, $time, $capacity);
    }

    /** @return list<string> */
    private function starts(CarbonImmutable $day): array
    {
        return app(SlotResolver::class)->on($this->store->id, $day)->map(fn (ProviderSlot $s): string => $s->startLabel())->all();
    }

    private function assertBlocked(string $field, callable $change): void
    {
        try {
            $change();
        } catch (BookingBlockedException $e) {
            $this->assertSame($field, $e->field);

            return;
        }

        $this->fail('The change was not refused.');
    }

    private function book(): Booking
    {
        return app(PlaceBookingAction::class)->handle(new PlaceBookingData(
            customerId: $this->customer->id, serviceId: $this->service->id, packageId: $this->basic->id,
            location: ServiceLocation::AtCustomer, addressId: $this->home->id, startsAt: $this->day->setTime(9, 0),
        ));
    }
}
