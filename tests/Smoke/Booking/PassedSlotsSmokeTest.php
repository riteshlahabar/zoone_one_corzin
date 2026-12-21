<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Booking\Data\PlaceBookingData;
use App\Actions\Booking\PlaceBookingAction;
use App\Booking\SlotCalendar;
use App\Enums\ServiceLocation;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Service\Livewire\BookingSlot;
use Modules\Customer\Service\Livewire\ServiceDetail;
use Modules\Customer\Service\Support\BookingDraft;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\TestCase;

/**
 * "Full" means booked up. A slot that has passed or starts inside the minimum
 * notice is hidden instead. The provider has 09:00, 13:00 and 17:00 daily.
 *
 *   php artisan test --filter=PassedSlotsSmokeTest
 */
final class PassedSlotsSmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildServiceProvider('passed-slots');
        $this->actingAs($this->customer);
        app(BookingDraft::class)->merge($this->service->id, [
            'package_id' => $this->basic->id, 'location' => ServiceLocation::AtCustomer->value, 'address_id' => $this->home->id,
        ]);
    }

    public function test_passed_and_too_soon_slots_are_hidden_not_full(): void
    {
        $this->travelTo($this->todayAt('12:30'));

        Livewire::test(BookingSlot::class, ['id' => $this->service->id])
            ->call('pickDate', $this->today())
            ->assertDontSee('09:00 AM')
            ->assertDontSee('01:00 PM')
            ->assertSee('05:00 PM')
            ->assertDontSeeHtml('<small>Full</small>');

        $this->assertFalse(app(SlotCalendar::class)->isFree($this->store->id, $this->todayAt('09:00'), 180));
        $this->assertFalse(app(SlotCalendar::class)->isFree($this->store->id, $this->todayAt('13:00'), 180));
    }

    public function test_a_booked_slot_still_says_full(): void
    {
        $this->travelTo($this->todayAt('07:00'));
        app(PlaceBookingAction::class)->handle(new PlaceBookingData(
            customerId: $this->customer->id,
            serviceId: $this->service->id,
            packageId: $this->basic->id,
            location: ServiceLocation::AtCustomer,
            addressId: $this->home->id,
            startsAt: $this->todayAt('13:00'),
        ));

        Livewire::test(BookingSlot::class, ['id' => $this->service->id])
            ->call('pickDate', $this->today())
            ->assertSee('01:00 PM')
            ->assertSeeHtml('<small>Full</small>');
    }

    public function test_a_day_with_no_slot_left_is_closed(): void
    {
        $this->travelTo($this->todayAt('16:30'));
        $today = IstDate::today();

        $this->assertSame(
            [$today->addDay()->format('Y-m-d')],
            app(SlotCalendar::class)->openDates($this->store->id, $today, $today->addDay()),
        );

        Livewire::test(BookingSlot::class, ['id' => $this->service->id])
            ->call('pickDate', $this->today())
            ->assertSee('No slots left on this day.');

        Livewire::test(ServiceDetail::class, ['id' => $this->service->id])
            ->set('date', $this->today())
            ->assertSee('No slots left on this day.');
    }

    public function test_the_service_description_keeps_its_line_breaks_and_stays_escaped(): void
    {
        $this->service->forceFill(['description' => "First line\n<b>Second</b> line"])->save();

        Livewire::test(ServiceDetail::class, ['id' => $this->service->id])
            ->set('tab', 'about')
            ->assertSeeHtml("<p style=\"white-space:pre-line\">First line\n&lt;b&gt;Second&lt;/b&gt; line</p>");
    }

    private function today(): string
    {
        return IstDate::today()->format('Y-m-d');
    }

    private function todayAt(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse($this->today().' '.$time, IstDate::TIMEZONE);
    }
}
