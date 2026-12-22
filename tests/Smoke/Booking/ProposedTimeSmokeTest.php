<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Booking\ConfirmBookingAction;
use App\Actions\Booking\Data\PlaceBookingData;
use App\Actions\Booking\PlaceBookingAction;
use App\Actions\Booking\RequestRescheduleAction;
use App\Enums\BookingStatus;
use App\Enums\ServiceLocation;
use App\Enums\ServicePriceType;
use App\Models\Booking;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Seller\Booking\Livewire\BookingDetail;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\TestCase;

/**
 * The seller proposes a date and one of its free slots, never a typed time,
 * and sees whether a time a customer asks for is still free. The provider has
 * 09:00, 13:00 and 17:00 daily, one job each of up to 3 hours.
 *
 *   php artisan test --filter=ProposedTimeSmokeTest
 */
final class ProposedTimeSmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildServiceProvider('proposed-time');
    }

    public function test_only_free_times_are_offered_and_not_the_current_one(): void
    {
        $booking = $this->book('09:00');
        $this->book('13:00');

        $this->page($booking)->assertDontSeeHtml('id="proposedTime"')->assertSee('(optional)')
            ->set('proposedDate', $this->date())
            ->assertViewHas('timeSlots', fn (array $slots): bool => array_column($slots, 'time') === ['17:00'])
            ->set('proposedTime', '17:00')->call('propose')->assertHasNoErrors();

        $this->assertSame(BookingStatus::AwaitingCustomer, $booking->refresh()->status);
        $this->assertTrue($this->at('17:00')->equalTo($booking->proposed_starts_at));
    }

    public function test_a_day_with_no_free_time_says_so(): void
    {
        $booking = $this->book('09:00');
        $this->book('13:00');
        $this->book('17:00');

        $this->page($booking)->set('proposedDate', $this->date())
            ->assertSee('No free time on this day. Try another date.')
            ->call('propose')->assertHasErrors('proposedTime')
            ->assertDispatched('crud-focus-invalid', field: 'proposedTime');
    }

    public function test_a_time_that_is_not_free_is_refused_on_the_server(): void
    {
        $booking = $this->book('09:00');
        $this->book('13:00');

        foreach (['13:00', '10:30'] as $time) {
            $this->page($booking)->set('proposedDate', $this->date())->set('proposedTime', $time)
                ->call('propose')->assertHasErrors('proposedTime')->assertNoRedirect();
        }
        $this->page($booking)->set('proposedDate', '2026-99-99')->set('proposedTime', '13:00')->call('propose')->assertHasErrors('proposedDate');

        $this->assertNull($booking->refresh()->proposed_starts_at);
    }

    public function test_a_price_alone_and_a_quotation_still_work(): void
    {
        $booking = $this->book('09:00');
        $this->page($booking)->call('propose')->assertHasErrors('proposedDate')
            ->set('proposedPrice', '1600')->call('propose')->assertHasNoErrors();
        $this->assertSame([160000, null], [(int) $booking->refresh()->proposed_price_paise, $booking->proposed_starts_at]);

        $quoted = $this->book('13:00');
        $this->service->forceFill(['price_type' => ServicePriceType::Quotation->value])->save();
        $this->page($quoted)->call('propose')->assertHasErrors('proposedPrice')
            ->assertDispatched('crud-focus-invalid', field: 'proposedPrice')
            ->set('proposedPrice', '2500')->call('propose')->assertHasNoErrors();
        $this->assertSame(250000, (int) $quoted->refresh()->proposed_price_paise);
    }

    public function test_a_reschedule_request_says_whether_its_time_is_still_free(): void
    {
        $booking = $this->book('09:00');
        app(ConfirmBookingAction::class)->handle($booking);
        app(RequestRescheduleAction::class)->handle($booking->refresh(), $this->at('17:00'), 'Personal schedule changed');
        $this->page($booking)->assertSee('This time is still free.');

        $this->book('17:00');
        $this->page($booking)->assertSee('This time is no longer free.')->call('approveReschedule');
        $this->assertTrue($this->at('09:00')->equalTo($booking->refresh()->starts_at));
    }

    private function page(Booking $booking): Testable
    {
        return Livewire::actingAs($this->owner)->test(BookingDetail::class, ['id' => $booking->id]);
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

    private function date(): string
    {
        return IstDate::today()->addDays(3)->format('Y-m-d');
    }

    private function at(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse($this->date().' '.$time, IstDate::TIMEZONE);
    }
}
