<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Places\Contracts\NearbyPlacesSource;
use App\Places\Google\GooglePlaceTypes;
use App\Places\PlacesUnavailable;
use App\Places\PlaceType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Finder\Finder;
use Tests\Smoke\Concerns\FakesGooglePlaces;
use Tests\TestCase;

/**
 * What we send to the Google Places API and what we make of its answers.
 * Always through Http::fake — the real API is never called from a test.
 *
 *   php artisan test --filter=GooglePlacesSourceSmokeTest
 */
final class GooglePlacesSourceSmokeTest extends TestCase
{
    use FakesGooglePlaces;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpGooglePlaces();
    }

    private function source(): NearbyPlacesSource
    {
        return app(NearbyPlacesSource::class);
    }

    public function test_the_search_asks_for_only_the_fields_a_card_shows(): void
    {
        $this->fakeSearch([]);
        $this->source()->near(PlaceType::Hospital, 18.52041234, self::LNG, 5, false, '1.1.1.1');

        Http::assertSent(function (Request $r): bool {
            $this->assertSame('POST', $r->method());
            $this->assertSame('https://places.googleapis.com/v1/places:searchNearby', $r->url());
            $this->assertSame([self::KEY], $r->header('X-Goog-Api-Key'));
            $this->assertSame(['places.id,places.displayName.text,places.location,places.shortFormattedAddress,'
                .'places.primaryType,places.types,places.businessStatus,places.attributions'], $r->header('X-Goog-FieldMask'));
            $this->assertSame(['hospital', 'general_hospital', 'medical_clinic'], $r['includedTypes']);
            $this->assertSame(20, $r['maxResultCount']);
            $this->assertSame('DISTANCE', $r['rankPreference']);
            $this->assertEquals(['center' => ['latitude' => 18.52, 'longitude' => 73.857], 'radius' => 5000], $r['locationRestriction']['circle']);

            return true;
        });
    }

    public function test_opening_hours_are_requested_only_for_open_now(): void
    {
        $this->fakeSearch([
            $this->googlePlace('open-place-1', 'Open', ['currentOpeningHours' => ['openNow' => true]]),
            $this->googlePlace('shut-place-1', 'Shut', ['currentOpeningHours' => ['openNow' => false]]),
            $this->googlePlace('unknown-place', 'Unknown'),
        ]);

        $places = $this->source()->near(PlaceType::Hospital, self::LAT, self::LNG, 5, true, '1.1.1.1');

        $this->assertSame(['Open'], $places->pluck('name')->all());
        Http::assertSent(fn (Request $r): bool => str_ends_with($r->header('X-Goog-FieldMask')[0], ',places.currentOpeningHours.openNow'));
    }

    public function test_every_type_maps_to_google_and_back(): void
    {
        foreach (PlaceType::cases() as $type) {
            foreach (GooglePlaceTypes::for($type) as $google) {
                $this->assertSame($type, GooglePlaceTypes::match([$google], $google, null));
            }
        }

        $this->assertLessThanOrEqual(50, count(GooglePlaceTypes::for(null)), 'Google allows 50 types per search.');
        $this->assertSame(PlaceType::Atm, GooglePlaceTypes::match(['gas_station', 'atm'], 'gas_station', PlaceType::Atm));
        $this->assertSame(PlaceType::Petrol, GooglePlaceTypes::match(['atm', 'gas_station'], 'gas_station', null));
        $this->assertNull(GooglePlaceTypes::match(['bakery'], 'bakery', null));
    }

    public function test_replies_are_normalised_and_keep_googles_order(): void
    {
        $this->fakeSearch([
            $this->googlePlace('near-place-1', '', ['shortFormattedAddress' => 'MG Road, Pune']),
            $this->googlePlace('far-place-11', 'Far', ['location' => ['latitude' => 18.56, 'longitude' => self::LNG]]),
            $this->googlePlace('gone-place-1', 'Gone', ['businessStatus' => 'CLOSED_PERMANENTLY']),
            $this->googlePlace('bakery-place', 'Bakery', ['types' => ['bakery'], 'primaryType' => 'bakery']),
            $this->googlePlace('../../evil?x', 'Bad id'),
            $this->googlePlace('nowhere-place', 'No point', ['location' => null]),
        ]);

        $places = $this->source()->near(PlaceType::Hospital, self::LAT, self::LNG, 5, false, '1.1.1.1');

        $this->assertSame(['near-place-1', 'far-place-11'], $places->pluck('id')->all());
        $this->assertSame('Hospital', $places[0]->name, 'An unnamed place takes its type label.');
        $this->assertSame('MG Road, Pune', $places[0]->address);
        $this->assertNull($places[0]->openNow);
        $this->assertEqualsWithDelta(4.4, $places[1]->distanceKm, 0.2);
    }

    public function test_nothing_is_cached_so_a_repeat_search_asks_again(): void
    {
        $this->fakeSearch([$this->googlePlace('near-place-1', 'Near')]);

        $this->source()->near(PlaceType::Hospital, self::LAT, self::LNG, 5, false, '1.1.1.1');
        $this->source()->near(PlaceType::Hospital, self::LAT, self::LNG, 5, false, '1.1.1.1');

        Http::assertSentCount(2);
    }

    public function test_lookups_are_limited_per_visitor(): void
    {
        config(['places.lookups_per_minute' => 1]);
        $this->fakeSearch([]);
        $this->source()->near(PlaceType::Atm, self::LAT, self::LNG, 5, false, '9.9.9.9');
        $this->source()->near(PlaceType::Atm, self::LAT, self::LNG, 5, false, '8.8.8.8');

        try {
            $this->source()->near(PlaceType::Parking, self::LAT, self::LNG, 5, false, '9.9.9.9');
            $this->fail('The second lookup should have been refused.');
        } catch (PlacesUnavailable $e) {
            $this->assertStringContainsString('searched a lot', $e->getMessage());
        }

        Http::assertSentCount(2);
    }

    public function test_a_malformed_id_is_never_sent(): void
    {
        Http::fake();

        foreach (['', 'short', '../../../evil', 'abc?key=1234567', "validlooking\n", str_repeat('a', 501)] as $id) {
            $this->assertNull($this->source()->find($id, '1.1.1.1'));
        }

        Http::assertNothingSent();
    }

    public function test_failures_never_log_the_key_or_googles_message(): void
    {
        $logged = [];
        Event::listen(MessageLogged::class, function (MessageLogged $e) use (&$logged): void {
            $logged[] = $e->message.' '.json_encode($e->context);
        });
        Http::fakeSequence()
            ->push(['error' => ['status' => 'RESOURCE_EXHAUSTED', 'message' => 'Quota for '.self::KEY]], 429)
            ->push('not json', 200)
            ->push('', 302, ['Location' => 'https://evil.example'])
            ->pushFailedConnection('cURL error 28 '.self::KEY);

        for ($i = 0; $i < 4; $i++) {
            try {
                $this->source()->near(null, self::LAT, self::LNG, 5, false, '1.1.1.1');
                $this->fail('The lookup should have failed.');
            } catch (PlacesUnavailable $e) {
                $this->assertStringNotContainsString(self::KEY, (string) $e);
            }
        }

        $this->assertCount(4, $logged);
        $this->assertStringContainsString('429', $logged[0]);
        $this->assertStringContainsString('RESOURCE_EXHAUSTED', $logged[0]);
        $this->assertStringContainsString(class_basename(ConnectionException::class), $logged[3]);
        $this->assertStringNotContainsString(self::KEY, implode($logged));
    }

    public function test_no_trace_of_the_old_map_source_is_left(): void
    {
        $files = Finder::create()->files()->in([app_path(), config_path(), base_path('modules'), resource_path()])
            ->contains('/openstreetmap|overpass|nominatim/i');

        $this->assertSame([], array_keys(iterator_to_array($files)));
    }
}
