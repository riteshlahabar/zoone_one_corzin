<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Booking\Data\PlaceBookingData;
use App\Actions\Booking\PlaceBookingAction;
use App\Enums\ItemKind;
use App\Enums\ServiceLocation;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Booking\Livewire\ServicePackages;
use Modules\Seller\Catalog\Livewire\ServiceForm;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\TestCase;

/**
 * Meesho point 3 for services: the same commission is taken on a booking's
 * price (not its visit fee), so the service price, each package and the
 * visit fee get their "You will receive" line. The fixture's slab is 10%.
 *
 *   php artisan test --filter=ServiceYouWillReceiveSmokeTest
 */
final class ServiceYouWillReceiveSmokeTest extends TestCase
{
    use BuildsAServiceProvider, MakesSubcategories, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildServiceProvider('service-receive');
        $this->actingAs($this->owner);
    }

    public function test_the_service_price_and_visit_fee_get_their_lines(): void
    {
        Livewire::test(ServiceForm::class)
            ->set('form.category_id', (string) $this->ownCategory($this->serviceCategory, ItemKind::Service)->id)
            ->set('form.price_rupees', '699')
            ->assertSee('You will receive ₹629.10 per booking (₹699.00 price − ₹69.90 ZooneOne commission at 10%)')
            ->assertSee('Visit fees are paid to you in full.')
            ->set('form.service_location', 'customer')
            ->set('form.visit_fee_rupees', '49')
            ->assertSee('You will receive all of the ₹49.00 visit fee: ZooneOne takes no commission on it.');

        $this->get(route('seller.service.edit', ['id' => $this->service->id]))->assertOk()
            ->assertSee('You will receive ₹1,349.10 per booking (₹1,499.00 price − ₹149.90 ZooneOne commission at 10%)', false);
    }

    public function test_a_package_line_equals_what_a_booking_of_it_is_charged(): void
    {
        $packages = Livewire::test(ServicePackages::class, ['serviceId' => $this->service->id])
            ->call('edit', $this->basic->id)
            ->assertSee('You will receive ₹1,349.10 per booking (₹1,499.00 price − ₹149.90 ZooneOne commission at 10%)');
        $this->assertSame('You will receive ₹3,149.10 per booking (₹3,499.00 price − ₹349.90 ZooneOne commission at 10%)',
            $packages->instance()->receiveLine('3499', 'booking')['text']);

        $booking = app(PlaceBookingAction::class)->handle(new PlaceBookingData(
            customerId: $this->customer->id,
            serviceId: $this->service->id,
            packageId: $this->basic->id,
            location: ServiceLocation::AtCustomer,
            addressId: $this->home->id,
            startsAt: CarbonImmutable::parse(IstDate::today()->addDay()->format('Y-m-d').' 09:00', IstDate::TIMEZONE)->utc(),
        ));

        // 1499 + the 49 visit fee: commission only on the 1499, the fee is the provider's.
        $this->assertSame(14990, (int) $booking->commission_paise);
        $this->assertSame(134910 + 4900, (int) $booking->seller_payout_paise);
    }
}
