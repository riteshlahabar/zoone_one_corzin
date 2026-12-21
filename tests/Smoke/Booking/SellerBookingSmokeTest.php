<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Booking\Data\PlaceBookingData;
use App\Actions\Booking\PlaceBookingAction;
use App\Actions\Booking\RequestRescheduleAction;
use App\Actions\Booking\SendEnquiryAction;
use App\Enums\BookingStatus;
use App\Enums\BusinessType;
use App\Enums\ServiceLocation;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Seller;
use App\Models\User;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Booking\Livewire\BookingDetail;
use Modules\Seller\Booking\Livewire\EnquiryReply;
use Modules\Seller\Booking\Livewire\ServicePackages;
use Modules\Seller\Booking\Livewire\SlotSchedule;
use Modules\Seller\Shell\SellerMenu;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Concerns\ReadsTheSidebar;
use Tests\TestCase;

/**
 * The provider half: every screen loads, the provider walks a booking to
 * completion, approves a reschedule, edits slots and packages, and replies
 * to an enquiry. Another store's booking is a 404.
 *
 *   php artisan test --filter=SellerBookingSmokeTest
 */
final class SellerBookingSmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use ReadsTheSidebar;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildServiceProvider('seller-bookings');
    }

    public function test_every_provider_screen_loads(): void
    {
        $booking = $this->placeBooking('09:00');
        $enquiry = app(SendEnquiryAction::class)->handle($this->customer->id, $this->service->id, 'Weekend?');
        $this->actingAs($this->owner);

        $this->get(route('seller.booking.index'))->assertOk()->assertSee($booking->reference);
        $this->get(route('seller.booking.show', ['id' => $booking->id]))->assertOk()->assertSee('Accept booking');
        $this->get(route('seller.booking.slots'))->assertOk();
        $this->get(route('seller.service.edit', ['id' => $this->service->id]))->assertOk()->assertSee('Premium');
        $this->get(route('seller.enquiry.index'))->assertOk()->assertSee('Weekend?');
        $this->get(route('seller.enquiry.show', ['id' => $enquiry->id]))->assertOk();
    }

    public function test_the_menu_shows_the_services_group_for_service_stores_only(): void
    {
        $labelsFor = function (BusinessType $type): array {
            $this->marketplaceCategory->forceFill(['business_type' => $type->value])->save();

            return collect(app(SellerMenu::class)->for($this->store->fresh(), mayTrade: true))
                ->pluck('label')->all();
        };

        $this->assertContains('Services', $labelsFor(BusinessType::Service));
        $this->assertNotContains('Services', $labelsFor(BusinessType::Product));
    }

    /** Detail and enquiry screens keep the Bookings menu open (data-zo-active). */
    public function test_detail_screens_keep_the_bookings_menu_open(): void
    {
        $booking = $this->placeBooking('09:00');
        $enquiry = app(SendEnquiryAction::class)->handle($this->customer->id, $this->service->id, 'Weekend?');
        $this->actingAs($this->owner);

        $show = $this->get(route('seller.booking.show', ['id' => $booking->id]))->getContent();
        $this->assertFalse($this->sidebarMarksActive($show, 'Services'));
        $this->assertTrue($this->sidebarMarksActive($show, 'Bookings'));

        $reply = $this->get(route('seller.enquiry.show', ['id' => $enquiry->id]))->getContent();
        $this->assertTrue($this->sidebarMarksActive($reply, 'Bookings'));
        $this->assertTrue($this->sidebarMarksActive($reply, 'Enquiries'));
    }

    public function test_the_provider_walks_a_booking_to_completed(): void
    {
        $booking = $this->onItsDay($this->placeBooking('09:00'));
        $this->actingAs($this->owner);
        $screen = Livewire::test(BookingDetail::class, ['id' => $booking->id]);

        foreach ([BookingStatus::Confirmed, BookingStatus::InProgress, BookingStatus::Completed] as $target) {
            $screen->call('move', $target->value);
        }

        $this->assertSame(BookingStatus::Completed, $booking->refresh()->status);
    }

    public function test_a_job_cannot_be_started_or_completed_before_its_day(): void
    {
        // Late evening in India: the booked day is tomorrow there, whatever the clock says elsewhere.
        $this->travelTo(IstDate::today()->setTime(23, 50));
        $booking = $this->placeBooking('09:00');
        $day = IstDate::date($booking->starts_at);
        $this->actingAs($this->owner);
        $screen = Livewire::test(BookingDetail::class, ['id' => $booking->id])->call('move', BookingStatus::Confirmed->value);

        Livewire::test(BookingDetail::class, ['id' => $booking->id])->assertSeeHtml('data-too-early')
            ->assertSee("The job can be started and completed from {$day}.")
            ->call('move', BookingStatus::InProgress->value)
            ->assertSee("This booking is for {$day}. You can start the job from that day.");
        $this->assertSame(BookingStatus::Confirmed, $booking->refresh()->status);

        // Started before this rule, or moved to a later day since.
        $booking->forceFill(['status' => BookingStatus::InProgress->value])->save();
        $screen->call('move', BookingStatus::Completed->value);
        $this->assertSame(BookingStatus::InProgress, $booking->refresh()->status);
        $this->assertNull($booking->completed_at);

        // Ten minutes later it is the day, long before the booked hour.
        $this->travel(10)->minutes();
        Livewire::test(BookingDetail::class, ['id' => $booking->id])->assertDontSeeHtml('data-too-early')
            ->call('move', BookingStatus::Completed->value);
        $this->assertSame(BookingStatus::Completed, $booking->refresh()->status);
    }

    public function test_declining_needs_a_reason(): void
    {
        $booking = $this->placeBooking('09:00');
        $this->actingAs($this->owner);

        Livewire::test(BookingDetail::class, ['id' => $booking->id])
            ->call('move', 'declined')->assertSet('declining', true)
            ->call('move', 'declined')->assertHasErrors(['reason'])
            ->set('reason', 'Fully booked that week')
            ->call('move', 'declined');

        $this->assertSame(BookingStatus::Declined, $booking->refresh()->status);
    }

    public function test_the_provider_approves_a_reschedule(): void
    {
        $booking = $this->placeBooking('09:00');
        app(RequestRescheduleAction::class)->handle($booking, $this->tomorrowAt('17:00'), 'Not at home');
        $this->actingAs($this->owner);

        Livewire::test(BookingDetail::class, ['id' => $booking->id])->call('approveReschedule');

        $this->assertTrue($booking->refresh()->starts_at->equalTo($this->tomorrowAt('17:00')));
    }

    public function test_slots_packages_and_replies_save(): void
    {
        $this->actingAs($this->owner);

        Livewire::test(SlotSchedule::class)
            ->set('form.from', IstDate::today()->format('Y-m-d'))
            ->set('form.weekly', true)
            ->set('form.days', range(1, 7))
            ->set('form.from_time', '10:00')
            ->set('form.to_time', '11:00')
            ->set('form.capacity', 2)
            ->call('create')
            ->assertHasErrors(['form.from']);
        // The set-up has slots on every weekday, so none is made twice.
        $this->assertDatabaseCount('provider_slots', 21);

        Livewire::test(ServicePackages::class, ['serviceId' => $this->service->id])
            ->set('form.name', 'Kitchen only')
            ->set('form.price_rupees', '799')
            ->set('form.duration_min_minutes', '60')
            ->set('form.duration_max_minutes', '90')
            ->call('savePackage')
            ->assertHasNoErrors();
        $this->assertSame(3, $this->service->packages()->count());

        $enquiry = app(SendEnquiryAction::class)->handle($this->customer->id, $this->service->id, 'Weekend?');
        Livewire::test(EnquiryReply::class, ['id' => $enquiry->id])->set('reply', 'Yes, Saturdays.')->call('send')->assertHasNoErrors();
        $this->assertTrue($enquiry->refresh()->isAnswered());
    }

    public function test_another_stores_booking_is_not_found(): void
    {
        $booking = $this->placeBooking('09:00');
        $other = User::query()->create([
            'name' => 'Other Seller', 'email' => 'other-seller@zooneone.test', 'password' => 'password',
            'role' => UserRole::Seller, 'is_active' => true,
        ]);
        $booking->forceFill(['seller_id' => $this->pendingOtherStore($other)->id])->save();

        $this->actingAs($this->owner)->get(route('seller.booking.show', ['id' => $booking->id]))->assertNotFound();
    }

    private function pendingOtherStore(User $owner): Seller
    {
        return Seller::query()->create([
            'user_id' => $owner->id, 'store_name' => 'Other Store',
            'slug' => 'other-store', 'phone' => '9900110033', 'address_line' => '2 Road', 'city' => 'Pune',
            'state' => 'Maharashtra', 'pincode' => '411001', 'lat' => '18.52', 'lng' => '73.85',
            'zone_radius_km' => '5.00', 'delivery_type' => 'seller',
        ]);
    }

    private function placeBooking(string $time): Booking
    {
        return app(PlaceBookingAction::class)->handle(new PlaceBookingData(
            customerId: $this->customer->id,
            serviceId: $this->service->id,
            packageId: $this->basic->id,
            location: ServiceLocation::AtCustomer,
            addressId: $this->home->id,
            startsAt: $this->tomorrowAt($time),
        ));
    }

    private function tomorrowAt(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse(IstDate::today()->addDay()->format('Y-m-d').' '.$time, IstDate::TIMEZONE);
    }
}
