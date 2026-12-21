<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\SellerStatus;
use App\Models\Seller;
use App\Places\NearbyReach;
use App\Repositories\Contracts\NearbyPlaceRepositoryContract;
use App\Support\CustomerLocation;
use Database\Seeders\PincodeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Place\Livewire\NearbyPlaces;
use Modules\Customer\Place\Livewire\PlaceDetails;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * `/places` and `/places/{id}`: approved stores as places to visit.
 *
 * The status filter is the thing most worth proving, as on `/stores`: an
 * unapproved store must be absent from the list and a 404 by id. Then that
 * distance is measured from the session pincode and the radius is honoured.
 *
 *   php artisan test --filter=CustomerNearbyPlacesSmokeTest
 */
final class CustomerNearbyPlacesSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    /** The fixture store's own pincode. */
    private const NEAR = '411001';

    /** About 1,170 km away. */
    private const FAR = '110001';

    private Seller $pending;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('places');
        $this->seed(PincodeSeeder::class);
        $this->pending = $this->makeRivalStore('places');
    }

    public function test_the_list_renders_for_a_guest_with_approved_stores_only(): void
    {
        $this->assertSame(SellerStatus::Pending, $this->pending->status);

        $this->get(route('customer.places', ['type' => 'stores']))
            ->assertOk()
            ->assertSeeText('Find useful places')
            ->assertSeeText($this->store->store_name)
            ->assertDontSeeText($this->pending->store_name)
            ->assertSeeText('Choose your location');
    }

    public function test_a_chosen_pincode_shows_the_distance(): void
    {
        $this->withSession([CustomerLocation::SESSION_KEY => self::NEAR])
            ->get(route('customer.places', ['type' => 'stores']))
            ->assertOk()
            ->assertSeeText('Exploring around')
            ->assertSeeText($this->store->store_name)
            ->assertSee('away');
    }

    public function test_a_far_pincode_gets_the_nearest_store_further_away(): void
    {
        $page = app(NearbyPlaceRepositoryContract::class)
            ->page(['pincode' => self::FAR, 'within_km' => 25], 8, 1);

        $this->assertSame(NearbyReach::Further, $page->reach);
        $this->assertSame(1, $page->rows->total());
        $this->assertGreaterThan(1000, $page->nearestKm);
    }

    public function test_an_unknown_radius_falls_back_to_the_default(): void
    {
        $page = app(NearbyPlaceRepositoryContract::class)
            ->page(['pincode' => self::NEAR, 'within_km' => 99999], 8, 1);

        $this->assertSame([NearbyReach::Near, 1], [$page->reach, $page->rows->total()]);
        $this->assertNotNull($page->rows->items()[0]->distanceKm);
    }

    public function test_crafted_filters_are_refused_with_their_own_messages(): void
    {
        Livewire::test(NearbyPlaces::class)
            ->set('withinKm', 7)
            ->assertHasErrors(['withinKm' => 'in'])
            ->set('sort', 'id desc')
            ->assertHasErrors(['sort' => 'in'])
            ->set('search', str_repeat('a', 81))
            ->assertHasErrors(['search' => 'max']);
    }

    public function test_the_details_page_renders_the_place(): void
    {
        $this->get(route('customer.place', ['id' => $this->store->id]))
            ->assertOk()
            ->assertSeeText($this->store->store_name)
            ->assertSeeText('Plan your visit')
            ->assertSee('google.com/maps', false);
    }

    public function test_an_unapproved_or_missing_place_is_a_404(): void
    {
        $this->get(route('customer.place', ['id' => $this->pending->id]))->assertNotFound();
        $this->get(route('customer.place', ['id' => 999999]))->assertNotFound();
    }

    public function test_a_suspended_place_stops_being_readable_on_the_next_render(): void
    {
        $screen = Livewire::test(PlaceDetails::class, ['id' => $this->store->id])
            ->assertSeeText($this->store->store_name);

        $this->store->forceFill(['status' => SellerStatus::Suspended->value])->save();

        $screen->call('showTab', 'hours')->assertNotFound();
    }

    public function test_the_tabs_only_accept_their_own_keys(): void
    {
        Livewire::test(PlaceDetails::class, ['id' => $this->store->id])
            ->call('showTab', 'hours')
            ->assertSet('tab', 'hours')
            ->assertSeeText('India Standard Time')
            ->call('showTab', 'admin')
            ->assertSet('tab', 'overview');
    }

    public function test_the_nav_links_to_the_list(): void
    {
        $this->get(route('customer.home'))
            ->assertOk()
            ->assertSee(route('customer.places'), false);
    }
}
