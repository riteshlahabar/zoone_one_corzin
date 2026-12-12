<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Booking\ApproveRescheduleAction;
use App\Actions\Booking\CancelBookingAction;
use App\Actions\Booking\CompleteBookingAction;
use App\Actions\Booking\ConfirmBookingAction;
use App\Actions\Booking\Data\PlaceBookingData;
use App\Actions\Booking\PlaceBookingAction;
use App\Actions\Booking\RequestRescheduleAction;
use App\Actions\Booking\StartBookingAction;
use App\Booking\SlotCalendar;
use App\Enums\BookingStatus;
use App\Enums\ServiceLocation;
use App\Enums\UserRole;
use App\Exceptions\BookingBlockedException;
use App\Exceptions\BookingTransitionDeniedException;
use App\Models\Booking;
use App\Models\BookingQuestion;
use App\Models\User;
use App\Repositories\Contracts\ServiceRepositoryContract;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\BookingQuestion\Livewire\BookingQuestions;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\TestCase;

/**
 * The booking domain end to end: placing snapshots the catalog, a full slot
 * refuses a second customer, the provider drives the status, and the
 * customer cancels free.
 *
 *   php artisan test --filter=BookingDomainSmokeTest
 */
final class BookingDomainSmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildServiceProvider('booking-domain');
    }

    public function test_a_service_lists_with_its_cheapest_package(): void
    {
        $services = app(ServiceRepositoryContract::class);
        $found = $services->findPublicService($this->service->id);

        $this->assertNotNull($found);
        $this->assertCount(2, $found->packages);
        $this->assertSame(149900, (int) $found->packages->first()->price_paise);
        $this->assertNull($services->findPublicService($this->basic->id), 'a package is never a service page');
    }

    public function test_placing_snapshots_price_fee_and_times(): void
    {
        $booking = $this->place($this->tomorrowAt('09:00'));

        $this->assertSame(BookingStatus::AwaitingProvider, $booking->status);
        $this->assertSame(149900 + 4900, (int) $booking->total_paise);
        $this->assertSame('Basic', $booking->package_name);
        $this->assertSame(180, (int) $booking->starts_at->diffInMinutes($booking->ends_at));
        $this->assertStringStartsWith('ZSV-', $booking->reference);
        $this->assertSame(1, $booking->events()->count());
    }

    public function test_a_full_slot_refuses_the_next_customer(): void
    {
        $at = $this->tomorrowAt('09:00');
        $this->place($at);

        $this->expectException(BookingBlockedException::class);
        $this->place($at);
    }

    public function test_slots_show_taken_after_a_booking(): void
    {
        $at = $this->tomorrowAt('13:00');
        $this->place($at);

        $slots = app(SlotCalendar::class)->slotsOn($this->store->id, $at->setTimezone(IstDate::TIMEZONE), 180);
        $byTime = collect($slots)->keyBy('time');

        $this->assertFalse($byTime['13:00']['available']);
        $this->assertTrue($byTime['17:00']['available']);
    }

    public function test_the_provider_drives_the_status_and_the_customer_cannot(): void
    {
        $booking = $this->place($this->tomorrowAt('09:00'));

        $booking = app(ConfirmBookingAction::class)->handle($booking);
        $booking = app(StartBookingAction::class)->handle($booking);
        $booking = app(CompleteBookingAction::class)->handle($booking);

        $this->assertSame(BookingStatus::Completed, $booking->status);
        $this->assertNotNull($booking->completed_at);

        $this->expectException(BookingTransitionDeniedException::class);
        app(CancelBookingAction::class)->handle($booking, 'Changed my mind');
    }

    public function test_a_reschedule_moves_the_booking_only_once_approved(): void
    {
        $booking = $this->place($this->tomorrowAt('09:00'));
        $new = $this->tomorrowAt('17:00');

        $booking = app(RequestRescheduleAction::class)->handle($booking, $new, 'Not at home');
        $this->assertTrue($booking->hasPendingReschedule());
        $this->assertTrue($booking->starts_at->equalTo($this->tomorrowAt('09:00')));

        $booking = app(ApproveRescheduleAction::class)->handle($booking);
        $this->assertFalse($booking->hasPendingReschedule());
        $this->assertTrue($booking->starts_at->equalTo($new));
    }

    public function test_cancel_needs_a_reason_and_frees_the_slot(): void
    {
        $at = $this->tomorrowAt('09:00');
        $booking = $this->place($at);

        $booking = app(CancelBookingAction::class)->handle($booking, 'Booked by mistake');
        $this->assertSame(BookingStatus::Cancelled, $booking->status);

        $this->assertInstanceOf(Booking::class, $this->place($at));
    }

    public function test_another_customers_address_is_refused(): void
    {
        $this->expectException(BookingBlockedException::class);

        app(PlaceBookingAction::class)->handle(new PlaceBookingData(
            customerId: $this->owner->id,
            serviceId: $this->service->id,
            packageId: $this->basic->id,
            location: ServiceLocation::AtCustomer,
            addressId: $this->home->id,
            startsAt: $this->tomorrowAt('09:00'),
        ));
    }

    public function test_admin_questions_are_asked_and_answers_snapshotted(): void
    {
        $admin = User::query()->create([
            'name' => 'Q Admin', 'email' => 'q-admin@zooneone.test', 'password' => 'password',
            'role' => UserRole::Admin, 'is_active' => true,
        ]);
        // Questions are set on the marketplace category; its subcategory's services ask them.
        $this->actingAs($admin)->get(route('admin.booking-question.index'))->assertOk()->assertSee($this->marketplaceCategory->name);

        Livewire::test(BookingQuestions::class)
            ->set('label', 'Home size')
            ->set('options', "1 BHK\n2 BHK")
            ->call('save')
            ->assertHasNoErrors();
        $question = BookingQuestion::query()->sole();

        try {
            $this->place($this->tomorrowAt('09:00'));
            $this->fail('A required question must be answered.');
        } catch (BookingBlockedException $e) {
            $this->assertSame("answers.{$question->id}", $e->field);
        }

        $booking = app(PlaceBookingAction::class)->handle(new PlaceBookingData(
            customerId: $this->customer->id, serviceId: $this->service->id, packageId: $this->basic->id,
            location: ServiceLocation::AtCustomer, addressId: $this->home->id,
            startsAt: $this->tomorrowAt('09:00'), answers: [$question->id => '2 BHK'],
        ));
        $this->assertSame([['label' => 'Home size', 'answer' => '2 BHK']], $booking->answerList());
    }

    private function place(CarbonImmutable $at): Booking
    {
        return app(PlaceBookingAction::class)->handle(new PlaceBookingData(
            customerId: $this->customer->id,
            serviceId: $this->service->id,
            packageId: $this->basic->id,
            location: ServiceLocation::AtCustomer,
            addressId: $this->home->id,
            startsAt: $at,
        ));
    }

    private function tomorrowAt(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse(IstDate::today()->addDay()->format('Y-m-d').' '.$time, IstDate::TIMEZONE)->utc();
    }
}
