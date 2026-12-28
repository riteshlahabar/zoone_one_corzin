<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\Category;
use App\Models\PincodeCentroid;
use App\Models\Place;
use App\Places\NearbyEntry;
use App\Places\NearbyListing;
use App\Places\NearbyPage;
use App\Repositories\Contracts\NearbyPlaceRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\CustomerLocation;
use App\Support\MapPoint;
use App\Support\NearbyPlace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Place\Livewire\NearbyPlaces;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\PlacesThingsAtDistances;
use Tests\TestCase;

/**
 * "Within 2, 5, 10 or 25 km" on /places is the real distance, from the GPS
 * point or else the pincode's centre, for the admin's places and for stores,
 * whatever their pincode and whoever they deliver to.
 *
 *   php artisan test --filter=NearbyRadiusSmokeTest
 */
final class NearbyRadiusSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use PlacesThingsAtDistances;
    use RefreshDatabase;

    private const HERE = '411001';

    /** Its centre is 1 km from HERE's. */
    private const NEXT_DOOR = '411002';

    private const CENTRE = [18.5204, 73.8567];

    private const AT = ['0.5', '1.9', '2.1', '4.9', '5.1', '9.9', '24', '26'];

    /** How many of AT are within each distance. */
    private const WITHIN = [2 => 2, 5 => 4, 10 => 6, 25 => 7];

    private Category $clinics;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('radius');
        $this->clinics = Category::query()->create(['name' => 'Clinics', 'slug' => 'clinics', 'business_type' => 'service', 'sort_order' => 1, 'is_active' => true]);
        PincodeCentroid::query()->create(['pincode' => self::HERE, 'lat' => self::CENTRE[0], 'lng' => self::CENTRE[1], 'city' => 'Pune', 'state' => 'Maharashtra']);
        [$lat, $lng] = $this->pointAt(...self::CENTRE, km: 1, bearing: 90);
        PincodeCentroid::query()->create(['pincode' => self::NEXT_DOOR, 'lat' => round($lat, 7), 'lng' => round($lng, 7), 'city' => 'Pune', 'state' => 'Maharashtra']);
        // Out of the way of every distance here.
        $this->store->update(['pincode' => '110001', 'lat' => '28.6330000', 'lng' => '77.2190000']);
    }

    public function test_every_distance_shows_exactly_what_is_inside_it_nearest_first(): void
    {
        $gps = $this->gpsAt(3, 200);

        foreach (['pincode' => [null, self::CENTRE], 'gps' => [$gps, [$gps->lat, $gps->lng]]] as $from => [$point, $origin]) {
            Place::query()->delete();

            foreach (self::AT as $i => $km) {
                // Every direction and either pincode; the names sort the wrong way round.
                $this->placeAt("{$from} ".(9 - $i)." place {$km}", $this->pointAt(...$origin, km: (float) $km, bearing: $i * 45), $this->clinics, $i % 2 ? self::HERE : self::NEXT_DOOR);
                $this->storeAt("{$from} ".(9 - $i)." store {$km}", $this->pointAt(...$origin, km: (float) $km + 0.01, bearing: $i * 45 + 20), $i % 2 ? self::NEXT_DOOR : self::HERE);
            }

            foreach (self::WITHIN as $km => $count) {
                $inside = array_slice(self::AT, 0, $count);
                $both = array_merge(...array_map(fn (string $at): array => ["place {$at}", "store {$at}"], $inside));

                $this->assertSame($both, $this->kinds($from, $this->look($km, $point)), "All, {$km} km, {$from}");
                $this->assertSame(array_map(fn (string $at): string => "place {$at}", $inside), $this->kinds($from, $this->look($km, $point, $this->clinics)), "Category, {$km} km, {$from}");
                $this->assertSame(array_map(fn (string $at): string => "store {$at}", $inside), $this->kinds($from, $this->stores($km, $point)), "Stores tab, {$km} km, {$from}");
            }

            $this->store->newQuery()->where('store_name', 'like', "{$from}%")->delete();
        }
    }

    public function test_the_pincode_a_place_is_in_does_not_make_it_near_or_far(): void
    {
        $this->placeAt('Same pincode 8 km', $this->pointAt(...self::CENTRE, km: 8, bearing: 180), $this->clinics);
        $this->placeAt('Other pincode 1 km', $this->pointAt(...self::CENTRE, km: 1, bearing: 270), $this->clinics, '411099');

        $this->assertSame(['Other pincode 1 km'], $this->names($this->look(5)));
        $this->assertSame(['Other pincode 1 km', 'Same pincode 8 km'], $this->names($this->look(10)));
    }

    public function test_the_corners_and_the_edge_of_the_square_are_right(): void
    {
        foreach ([0, 90, 180, 270] as $side) {
            $this->placeAt("Edge {$side}", $this->pointAt(...self::CENTRE, km: 24.995, bearing: $side), $this->clinics);
            $this->placeAt("Corner {$side}", $this->pointAt(...self::CENTRE, km: 25.1, bearing: $side + 45), $this->clinics);
        }

        $this->assertEqualsCanonicalizing(['Edge 0', 'Edge 90', 'Edge 180', 'Edge 270'], $this->names($this->look(25)));
    }

    public function test_a_store_that_does_not_deliver_here_is_listed_and_its_page_says_so(): void
    {
        $store = $this->storeAt('No Delivery Dairy', $this->pointAt(...self::CENTRE, km: 1.2), self::NEXT_DOOR);
        $listed = fn (): array => app(SellerRepositoryContract::class)->publiclyListedQuery(['serves_pincode' => self::HERE])->pluck('store_name')->all();

        $this->assertSame(['No Delivery Dairy'], $this->names($this->look(2)));
        $this->assertSame(['No Delivery Dairy'], $this->names($this->stores(2)));
        $this->assertSame([], $listed(), 'The other listings still go by delivery area.');

        app(CustomerLocation::class)->set(self::HERE);
        $page = route('customer.place', ['id' => $store->id]);
        $this->get($page)->assertOk()->assertSeeText('Does not sell to pincode 411001');

        $store->forceFill(['covers_all_india' => true])->save();
        $this->get($page)->assertOk()->assertDontSeeText('Does not sell to pincode');
        $this->assertSame(['No Delivery Dairy'], $listed());
    }

    public function test_a_store_without_a_map_location_is_last_and_claims_no_distance(): void
    {
        $this->storeAt('A Lost Here', null);
        $this->storeAt('A Lost Elsewhere', null, self::NEXT_DOOR);
        $near = $this->placeAt('Near Clinic', $this->pointAt(...self::CENTRE, km: 1.9), $this->clinics);

        $this->assertSame(['Near Clinic', 'A Lost Here'], $this->names($this->look(2)));
        app(CustomerLocation::class)->set(self::HERE);
        Livewire::test(NearbyPlaces::class)->assertSeeInOrder(['Near Clinic', '1.9 km away', 'A Lost Here', 'Distance not known'])->assertDontSee('A Lost Elsewhere');

        // Alone it is still the whole list: nothing further away comes with it.
        $near->update(['lat' => 18.70, 'lng' => 73.8567]);
        $this->assertSame(['A Lost Here'], $this->names($this->look(2)));
        $this->assertSame(['A Lost Here'], $this->names($this->stores(2)));
        Livewire::test(NearbyPlaces::class)->assertSee('1 place found.')->assertSee('Distance not known')->assertDontSee('Nothing within')->assertDontSee('Near Clinic');
    }

    public function test_a_store_pinned_at_the_middle_of_its_pincode_only_says_about(): void
    {
        $this->storeAt('Middle Mart', self::CENTRE);

        $this->assertSame('About 1 km', $this->look(2)->rows->first()->distanceLabel());
        $this->assertSame('About 3 km', $this->stores(5, $this->gpsAt(3, 0))->rows->first()->distanceLabel());
    }

    public function test_nothing_inside_shows_nothing_and_says_from_where(): void
    {
        $nothing = fn (Testable $page, string $from): Testable => $page->assertSeeText("within 5 km of {$from}. Try a bigger distance.")
            ->assertDontSee('Far Clinic')->assertDontSee('Smoke Kitchen')->assertSee('data-pins="[]"', false);
        $this->placeAt('Far Clinic', $this->pointAt(...self::CENTRE, km: 5.1), $this->clinics);
        $customer = app(CustomerLocation::class);

        $customer->set(self::HERE);
        $nothing(Livewire::test(NearbyPlaces::class), 'pincode 411001')
            ->assertSee('Distances are from the centre of pincode 411001.')->assertSee('Nothing within 5 km')
            ->set('withinKm', 10)->assertDontSee('Nothing within')->assertSee('5.1 km away')->assertDontSee('Smoke Kitchen');

        $customer->set(self::HERE, $this->gpsAt(4, 180));
        foreach (['all', 'clinics'] as $tab) {
            $nothing(Livewire::withQueryParams(['type' => $tab, 'km' => 5])->test(NearbyPlaces::class), 'your location')
                ->assertSee('Distances are from your current location.')
                ->set('withinKm', 10)->assertSee('9.1 km away');
        }
    }

    public function test_changing_the_distance_goes_back_to_page_one(): void
    {
        foreach (range(1, 12) as $i) {
            $this->placeAt("Clinic {$i}", $this->pointAt(...self::CENTRE, km: $i * 0.1), $this->clinics);
        }

        app(CustomerLocation::class)->set(self::HERE);
        Livewire::test(NearbyPlaces::class)->assertSee('Page 1 of 2')->call('nextPage')->assertSee('alt="Clinic 12"', false)->assertDontSee('alt="Clinic 8"', false)
            ->set('withinKm', 2)->assertSee('Page 1 of 2')->assertSee('alt="Clinic 1"', false)->assertDontSee('alt="Clinic 12"', false);
    }

    public function test_the_also_near_strips_measure_from_the_customer(): void
    {
        $gps = $this->gpsAt(3, 0);
        $place = $this->placeAt('Opened', self::CENTRE, $this->clinics);
        $this->placeAt('By The Customer', $this->pointAt($gps->lat, $gps->lng, 0.5), $this->clinics);
        $this->placeAt('Too Far', $this->pointAt($gps->lat, $gps->lng, 5.1), $this->clinics);
        $this->storeAt('Corner Store', $this->pointAt($gps->lat, $gps->lng, 26, 45));
        $near = $this->storeAt('Near Store', $this->pointAt($gps->lat, $gps->lng, 24), self::NEXT_DOOR);

        $also = app(NearbyListing::class)->alsoNear($place, self::HERE, 5, $gps);
        $this->assertSame(['By The Customer' => '500 m'], $also->mapWithKeys(fn (NearbyEntry $e): array => [$e->name => $e->distanceLabel()])->all());
        // Without a chosen location it is what is around the place itself.
        $this->assertSame(['By The Customer'], app(NearbyListing::class)->alsoNear($place, null, 5)->pluck('name')->all());

        $stores = app(NearbyPlaceRepositoryContract::class)->alsoNearby($this->store, self::HERE, 5, $gps);
        $this->assertSame([$near->id], $stores->map(fn (NearbyPlace $p): int => (int) $p->store->id)->all());
        $this->assertSame('24.0 km', app(NearbyPlaceRepositoryContract::class)->find((int) $near->id, self::HERE, $gps)?->distanceLabel());
    }

    private function gpsAt(float $km, float $bearing): MapPoint
    {
        $point = MapPoint::reported(...$this->pointAt(...self::CENTRE, km: $km, bearing: $bearing));
        $this->assertNotNull($point);

        return $point;
    }

    private function look(int $km, ?MapPoint $gps = null, ?Category $category = null): NearbyPage
    {
        return app(NearbyListing::class)->look(self::HERE, 50, 1, $category?->id, $km, gps: $gps);
    }

    private function stores(int $km, ?MapPoint $gps = null): NearbyPage
    {
        return app(NearbyPlaceRepositoryContract::class)->page(['pincode' => self::HERE, 'gps' => $gps, 'within_km' => $km], 50, 1);
    }

    /** @return list<string> */
    private function names(NearbyPage $page): array
    {
        return $page->rows->getCollection()->map(fn (NearbyEntry|NearbyPlace $row): string => $row instanceof NearbyEntry ? $row->name : $row->store->store_name)->all();
    }

    /** "gps 9 place 0.5" is "place 0.5". @return list<string> */
    private function kinds(string $from, NearbyPage $page): array
    {
        return array_map(fn (string $name): string => (string) preg_replace("/^{$from} \\d /", '', $name), $this->names($page));
    }
}
