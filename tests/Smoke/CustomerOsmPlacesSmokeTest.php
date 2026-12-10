<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\PincodeCentroid;
use App\Places\Contracts\NearbyPlacesSource;
use App\Places\PlaceType;
use App\Support\CustomerLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Modules\Customer\Place\Livewire\NearbyPlaces;
use Tests\TestCase;

/**
 * Real nearby places from OpenStreetMap (Overpass), always through
 * Http::fake — the real API is never called from a test.
 *
 *   php artisan test --filter=CustomerOsmPlacesSmokeTest
 */
final class CustomerOsmPlacesSmokeTest extends TestCase
{
    use RefreshDatabase;

    private const LAT = 18.5204;

    private const LNG = 73.8567;

    protected function setUp(): void
    {
        parent::setUp();

        PincodeCentroid::query()->create(['pincode' => '411001', 'lat' => self::LAT, 'lng' => self::LNG, 'city' => 'Pune', 'state' => 'Maharashtra']);
    }

    /** @param list<array<string, mixed>> $elements */
    private function fakeOverpass(array $elements): void
    {
        Http::fake(['overpass-api.de/*' => Http::response(['elements' => $elements])]);
    }

    /** @return list<array<string, mixed>> */
    private function sample(): array
    {
        return [
            ['type' => 'node', 'id' => 11, 'lat' => 18.5600, 'lon' => 73.8567,
                'tags' => ['amenity' => 'hospital', 'name' => 'Far Hospital', 'opening_hours' => '24/7']],
            ['type' => 'way', 'id' => 22, 'center' => ['lat' => 18.5210, 'lon' => 73.8570],
                'tags' => ['amenity' => 'clinic', 'website' => 'javascript:alert(1)', 'addr:street' => 'MG Road', 'addr:city' => 'Pune']],
            ['type' => 'node', 'id' => 33, 'lat' => 18.5300, 'lon' => 73.8500, 'tags' => ['shop' => 'bakery', 'name' => 'Not a place type']],
            ['type' => 'node', 'id' => 44, 'tags' => ['amenity' => 'hospital', 'name' => 'No coordinates']],
        ];
    }

    private function choosePune(): void
    {
        app(CustomerLocation::class)->set('411001');
    }

    public function test_the_type_query_preselects_the_tab_and_builds_its_query_from_the_whitelist(): void
    {
        $this->fakeOverpass($this->sample());
        $this->choosePune();

        Livewire::withQueryParams(['type' => 'hospital'])->test(NearbyPlaces::class)
            ->assertSet('type', 'hospital')
            ->assertSeeText('Hospitals nearby')
            ->assertSeeText('Far Hospital');

        Http::assertSent(fn (Request $r): bool => str_contains($r['data'], 'nwr["amenity"~"^(hospital|clinic)$"](around:5000,18.52000,73.85700);')
            && ! str_contains($r['data'], 'fuel')
            && str_starts_with($r->header('User-Agent')[0], 'ZooneOne'));
    }

    public function test_an_unknown_type_falls_back_to_all_and_never_reaches_the_query(): void
    {
        $this->fakeOverpass([]);
        $this->choosePune();

        Livewire::withQueryParams(['type' => '"];node(1);out;'])->test(NearbyPlaces::class)
            ->assertSet('type', 'all')
            ->call('selectType', 'shop"]')
            ->assertSet('type', 'all')
            ->set('type', 'bogus')
            ->assertHasErrors(['type' => 'in']);

        Http::assertNotSent(fn (Request $r): bool => str_contains((string) $r['data'], 'node(1)') || str_contains((string) $r['data'], 'shop'));
    }

    public function test_results_are_normalised_and_sorted_nearest_first(): void
    {
        $this->fakeOverpass($this->sample());

        $places = app(NearbyPlacesSource::class)->near(PlaceType::Hospital, self::LAT, self::LNG, 5, '1.1.1.1');

        $this->assertCount(2, $places);
        $this->assertSame([22, 11], $places->pluck('osmId')->all());
        $this->assertSame('Hospital', $places[0]->name, 'An unnamed place takes its type label.');
        $this->assertNull($places[0]->website, 'A javascript: website is dropped.');
        $this->assertSame('MG Road, Pune', $places[0]->address);
        $this->assertLessThan(0.1, $places[0]->distanceKm);
        $this->assertEqualsWithDelta(4.4, $places[1]->distanceKm, 0.2);
        $this->assertTrue($places[1]->isOpenNow());
    }

    public function test_a_repeat_search_in_the_same_rounded_cell_is_served_from_cache(): void
    {
        $this->fakeOverpass($this->sample());
        $source = app(NearbyPlacesSource::class);

        $source->near(PlaceType::Hospital, self::LAT, self::LNG, 5, '1.1.1.1');
        $source->near(PlaceType::Hospital, self::LAT - 0.0003, self::LNG + 0.0002, 5, '2.2.2.2');

        Http::assertSentCount(1);

        $source->near(PlaceType::Atm, self::LAT, self::LNG, 5, '1.1.1.1');
        Http::assertSentCount(2);
    }

    public function test_a_failed_lookup_shows_a_friendly_message(): void
    {
        Http::fake(['overpass-api.de/*' => Http::response('busy', 504)]);
        $this->choosePune();

        $this->get(route('customer.places', ['type' => 'atm']))->assertOk()
            ->assertSeeText("Couldn't load nearby places right now");
    }

    public function test_a_timeout_shows_the_same_friendly_message(): void
    {
        Http::fake(fn () => throw new ConnectionException('timed out'));
        $this->choosePune();

        Livewire::withQueryParams(['type' => 'petrol'])->test(NearbyPlaces::class)
            ->assertSeeText("Couldn't load nearby places right now");
    }

    public function test_uncached_lookups_are_limited_per_visitor(): void
    {
        config(['places.lookups_per_minute' => 1]);
        $this->fakeOverpass([]);
        $source = app(NearbyPlacesSource::class);

        $source->near(PlaceType::Atm, self::LAT, self::LNG, 5, '9.9.9.9');

        $this->expectExceptionMessage('searched a lot');
        $source->near(PlaceType::Parking, self::LAT, self::LNG, 5, '9.9.9.9');
    }

    public function test_without_a_location_the_page_asks_for_one_and_calls_nothing(): void
    {
        Http::fake();

        $this->get(route('customer.places', ['type' => 'hospital']))->assertOk()
            ->assertSeeText('Where should we look?')
            ->assertSee('zoUseMyLocation', false)
            ->assertSeeText('Choose pincode');

        Http::assertNothingSent();
    }

    public function test_osm_names_are_escaped(): void
    {
        $this->fakeOverpass([['type' => 'node', 'id' => 5, 'lat' => self::LAT, 'lon' => self::LNG,
            'tags' => ['amenity' => 'atm', 'name' => '<script>alert(1)</script>']]]);
        $this->choosePune();

        $this->get(route('customer.places', ['type' => 'atm']))->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee(route('customer.place.osm', ['osmType' => 'node', 'osmId' => 5]), false)
            ->assertSee('google.com/maps/dir/?api=1&amp;destination=18.520400,73.856700', false)
            ->assertDontSee('★');
    }

    public function test_the_details_page_shows_an_osm_place(): void
    {
        $this->fakeOverpass([['type' => 'way', 'id' => 77, 'center' => ['lat' => self::LAT, 'lon' => self::LNG],
            'tags' => ['amenity' => 'pharmacy', 'name' => 'City Pharmacy', 'phone' => '+91 20 1234 5678',
                'website' => 'https://citypharmacy.example', 'opening_hours' => 'Mo-Sa 09:00-21:00']]]);

        $this->get(route('customer.place.osm', ['osmType' => 'way', 'osmId' => 77]))->assertOk()
            ->assertSeeText('City Pharmacy')
            ->assertSeeText('Mo-Sa 09:00-21:00')
            ->assertSee('href="https://citypharmacy.example" target="_blank"', false)
            ->assertSee('rel="nofollow noopener noreferrer"', false)
            ->assertSee('tel:+912012345678', false);

        Http::assertSent(fn (Request $r): bool => str_contains($r['data'], 'way(77);'));
    }

    public function test_the_details_page_refuses_unknown_elements(): void
    {
        $this->fakeOverpass([]);

        $this->get('/places/osm/area/1')->assertNotFound();
        $this->get('/places/osm/node/abc')->assertNotFound();
        $this->get(route('customer.place.osm', ['osmType' => 'node', 'osmId' => 404]))->assertNotFound();
    }

    public function test_a_failed_details_lookup_is_a_message_not_an_error_page(): void
    {
        Http::fake(['overpass-api.de/*' => Http::response('', 500)]);
        $this->get(route('customer.place.osm', ['osmType' => 'node', 'osmId' => 405]))->assertOk()
            ->assertSeeText("Couldn't load nearby places right now");
    }

    public function test_home_explore_links_open_the_matching_tab(): void
    {
        $page = $this->get(route('customer.home'))->assertOk();

        foreach (['petrol', 'hospital', 'hotel', 'restaurant', 'ev'] as $type) {
            $page->assertSee(route('customer.places', ['type' => $type]), false);
        }
    }

    public function test_the_stores_tab_keeps_the_store_listing(): void
    {
        Http::fake();

        Livewire::withQueryParams(['type' => 'stores'])->test(NearbyPlaces::class)
            ->assertSet('type', 'stores')
            ->assertSeeText('All stores')
            ->assertSeeText('Every store here is a verified local business');

        Http::assertNothingSent();
    }
}
