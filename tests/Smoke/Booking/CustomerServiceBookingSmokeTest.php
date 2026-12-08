<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Booking\Data\PlaceBookingData;
use App\Actions\Booking\PlaceBookingAction;
use App\Enums\BookingStatus;
use App\Enums\ServiceLocation;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Enquiry;
use App\Models\User;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Service\Livewire\BookingCheckout;
use Modules\Customer\Service\Livewire\BookingForm;
use Modules\Customer\Service\Livewire\BookingSlot;
use Modules\Customer\Service\Livewire\ManageBooking;
use Modules\Customer\Service\Livewire\ServiceDetail;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\TestCase;

/**
 * The eleven customer service screens: each loads, the booking flow places
 * a booking end to end, and another customer's booking is a 404.
 *
 *   php artisan test --filter=CustomerServiceBookingSmokeTest
 */
final class CustomerServiceBookingSmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildServiceProvider('service-screens');
    }

    public function test_the_public_service_screens_load_for_a_guest(): void
    {
        $this->get(route('customer.services'))->assertOk()->assertSee('Smoke Kitchen');
        $this->get(route('customer.services.category', ['category' => 'home-cleaning']))->assertOk()->assertSee('Smoke Kitchen');
        $this->get(route('customer.services.show', ['id' => $this->service->id]))->assertOk()->assertSee('Deep Home Cleaning')->assertSee('Premium')->assertSee('09:00 AM');
    }

    public function test_a_package_or_unknown_id_is_not_a_service_page(): void
    {
        $this->get(route('customer.services.show', ['id' => $this->basic->id]))->assertNotFound();
        $this->get(route('customer.services.category', ['category' => 'nope']))->assertNotFound();
    }

    public function test_the_booking_steps_need_a_signed_in_customer(): void
    {
        $this->get(route('customer.book', ['id' => $this->service->id]))->assertRedirect(route('customer.login'));
        $this->get(route('customer.bookings'))->assertRedirect(route('customer.login'));
    }

    public function test_the_flow_places_a_booking_from_the_service_page(): void
    {
        $date = IstDate::today()->addDay()->format('Y-m-d');
        $this->actingAs($this->customer);

        Livewire::test(ServiceDetail::class, ['id' => $this->service->id])
            ->set('date', $date)
            ->call('selectSlot', '09:00')
            ->call('bookNow')
            ->assertHasNoErrors()
            ->assertRedirect(route('customer.book', ['id' => $this->service->id]));

        Livewire::test(BookingForm::class, ['id' => $this->service->id])
            ->assertSet('addressId', $this->home->id)
            ->call('continue')
            ->assertHasNoErrors()
            ->assertRedirect(route('customer.book.time', ['id' => $this->service->id]));

        Livewire::test(BookingSlot::class, ['id' => $this->service->id])
            ->assertSet('date', $date)
            ->assertSet('time', '09:00')
            ->assertSee('05:00 PM')
            ->call('continue')
            ->assertHasNoErrors()
            ->assertRedirect(route('customer.book.review', ['id' => $this->service->id]));

        Livewire::test(BookingCheckout::class, ['id' => $this->service->id])
            ->assertSee('Pay after service')
            ->call('confirm')
            ->assertHasNoErrors();

        $booking = Booking::query()->sole();
        $this->assertSame(BookingStatus::AwaitingProvider, $booking->status);
        $this->assertSame(154800, (int) $booking->total_paise);
    }

    public function test_every_booking_screen_loads_for_its_owner(): void
    {
        $booking = $this->placeBooking();
        $this->actingAs($this->customer);

        foreach (['customer.booking', 'customer.booking.confirmation', 'customer.booking.tracking', 'customer.booking.manage'] as $name) {
            $this->get(route($name, ['id' => $booking->id]))->assertOk()->assertSee($booking->reference);
        }
        $this->get(route('customer.bookings'))->assertOk()->assertSee($booking->reference);
    }

    public function test_another_customers_booking_is_not_found(): void
    {
        $booking = $this->placeBooking();
        $stranger = User::query()->create([
            'name' => 'Stranger', 'email' => 'stranger@zooneone.test', 'password' => 'password',
            'role' => UserRole::Customer, 'is_active' => true,
        ]);
        $this->actingAs($stranger);

        foreach (['customer.booking', 'customer.booking.confirmation', 'customer.booking.tracking', 'customer.booking.manage'] as $name) {
            $this->get(route($name, ['id' => $booking->id]))->assertNotFound();
        }
    }

    public function test_the_customer_cancels_from_the_manage_screen(): void
    {
        $booking = $this->placeBooking();

        Livewire::actingAs($this->customer)
            ->test(ManageBooking::class, ['id' => $booking->id])
            ->set('newDate', IstDate::today()->addDay()->format('Y-m-d'))
            ->assertSee('05:00 PM')
            ->call('setMode', 'cancel')
            ->call('submit')
            ->assertHasErrors(['reason'])
            ->set('reason', 'Booked by mistake')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertSame(BookingStatus::Cancelled, $booking->refresh()->status);
    }

    public function test_an_enquiry_reaches_the_provider(): void
    {
        Livewire::actingAs($this->customer)
            ->test(ServiceDetail::class, ['id' => $this->service->id])
            ->call('toggleEnquiry')
            ->set('message', 'Do you bring a vacuum?')
            ->call('sendEnquiry')
            ->assertHasNoErrors()
            ->assertSet('enquirySent', true);

        $this->assertSame($this->store->id, (int) Enquiry::query()->sole()->seller_id);
    }

    public function test_the_account_rail_links_to_my_bookings(): void
    {
        // The rail drops any link whose route is missing, so this is the guard
        // that My Bookings stays reachable now the services routes are up.
        $this->actingAs($this->customer)
            ->get(route('customer.account'))
            ->assertOk()
            ->assertSee('My Bookings')
            ->assertSee(route('customer.bookings'), false);
    }

    private function placeBooking(): Booking
    {
        return app(PlaceBookingAction::class)->handle(new PlaceBookingData(
            customerId: $this->customer->id,
            serviceId: $this->service->id,
            packageId: $this->basic->id,
            location: ServiceLocation::AtCustomer,
            addressId: $this->home->id,
            startsAt: CarbonImmutable::parse(IstDate::today()->addDay()->format('Y-m-d').' 13:00', IstDate::TIMEZONE),
        ));
    }
}
