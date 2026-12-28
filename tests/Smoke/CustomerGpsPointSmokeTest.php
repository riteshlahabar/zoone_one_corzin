<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\UserRole;
use App\Models\PincodeCentroid;
use App\Support\CustomerLocation;
use App\Support\MapPoint;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Place\Livewire\NearbyPlaces;
use Modules\Customer\Shell\Livewire\LocationPicker;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\PlacesThingsAtDistances;
use Tests\TestCase;

/**
 * The GPS point of "Use my current location": kept for the session beside
 * its pincode, dropped by any other choice, refused when it is nonsense, and
 * never shown, listed by or put in a link.
 *
 *   php artisan test --filter=CustomerGpsPointSmokeTest
 */
final class CustomerGpsPointSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use PlacesThingsAtDistances;
    use RefreshDatabase;

    /** About 4 km north-west of the centre of 411001, the nearest pincode. */
    private const LAT = 18.5463217;

    private const LNG = 73.8301984;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('gps');
        PincodeCentroid::query()->create(['pincode' => '411001', 'lat' => 18.5204, 'lng' => 73.8567, 'city' => 'Pune', 'state' => 'Maharashtra']);
        PincodeCentroid::query()->create(['pincode' => '411018', 'lat' => 18.6298, 'lng' => 73.7997, 'city' => 'Pimpri', 'state' => 'Maharashtra']);
    }

    public function test_the_point_is_kept_rounded_beside_its_pincode(): void
    {
        $this->pressGps(accuracy: 23.4);

        $this->assertSame('411001', $this->location()->pincode());
        $this->assertEquals(new MapPoint(18.5463, 73.8302, 23), $this->location()->gps());
        $this->assertSame(18.5204, $this->location()->point()?->lat, 'The other listings still measure from the pincode.');
    }

    public function test_every_other_choice_drops_the_point(): void
    {
        $choices = [
            'typed, the same pincode' => fn () => Livewire::test(LocationPicker::class)->set('pincode', '411001')->call('apply'),
            'a suggestion' => fn () => Livewire::test(LocationPicker::class)->call('choose', '411018'),
            'show everywhere' => fn () => Livewire::test(LocationPicker::class)->call('clear'),
            'a pincode put in the session by other code' => fn () => session()->put(CustomerLocation::SESSION_KEY, '411018'),
        ];

        foreach ($choices as $what => $choose) {
            $this->pressGps();
            $this->assertNotNull($this->location()->gps());
            $choose();
            $this->assertNull($this->location()->gps(), $what);
        }
    }

    public function test_a_default_address_is_measured_from_its_pincode(): void
    {
        $this->pressGps();
        session()->forget(CustomerLocation::SESSION_KEY);
        $this->makeAddress(['pincode' => '411001']);
        $this->actingAs($this->customer);

        $this->assertSame('411001', $this->location()->pincode());
        $this->assertNull($this->location()->gps());
        $this->get(route('customer.places'))->assertOk()->assertSee('from the centre of pincode 411001');
    }

    public function test_a_signed_in_customer_can_use_gps_too(): void
    {
        $this->assertSame(UserRole::Customer, $this->customer->role);
        $this->makeAddress(['pincode' => '411018']);
        $this->actingAs($this->customer);
        $this->pressGps();

        $this->assertSame('411001', $this->location()->pincode());
        $this->get(route('customer.places'))->assertOk()->assertSee('Distances are from your current location.');
    }

    public function test_tampered_points_are_refused_and_keep_nothing(): void
    {
        $bad = [['abc', 73.8], [18.5, null], [[18.5], [73.8]], [NAN, 73.8], [INF, 73.8], [-INF, 73.8], [1e300, 1e300], ['18.5; drop table places', 73.8],
            ['<script>alert(1)</script>', 73.8], [true, true], [18.5, 999], [51.5074, -0.1278], [0, 0], [38.1, 73.8], [18.5, 98.1]];

        foreach ($bad as $i => [$lat, $lng]) {
            Livewire::test(LocationPicker::class)->dispatch('use-coordinates', lat: $lat, lng: $lng, accuracy: 10)
                ->assertHasErrors('pincode')->assertDontSee('<script>alert(1)', false);
            $this->assertNull($this->location()->pincode(), "Row {$i}");
            $this->assertNull($this->location()->gps(), "Row {$i}");
        }

        // A bad accuracy alone is only left out.
        foreach (['x', -5, NAN, INF, [1], 1e12] as $accuracy) {
            $this->pressGps($accuracy);
            $this->assertEquals(new MapPoint(18.5463, 73.8302), $this->location()->gps());
        }
    }

    public function test_a_session_edited_by_hand_is_ignored(): void
    {
        foreach (['nonsense', ['411001', 18.5, 73.8], encrypt(['411001', 18.5, 73.8]), app('encrypter')->encryptString('["411001","x",73.8]'), app('encrypter')->encryptString('7')] as $kept) {
            session()->put([CustomerLocation::SESSION_KEY => '411001', 'customer.gps' => $kept]);
            $this->assertNull($this->location()->gps());
        }
    }

    public function test_the_point_is_in_no_page_and_not_readable_in_the_session(): void
    {
        $category = $this->marketplaceCategory;
        $place = $this->placeAt('Far Away', [28.6, 77.2], $category, '110001');
        $this->pressGps(accuracy: 40);

        foreach ([route('customer.home'), route('customer.places'), route('customer.places', ['type' => 'stores']), route('customer.places', ['type' => $category->slug]),
            route('customer.place', ['id' => $this->store->id]), route('customer.place.listed', ['id' => $place->id]), route('customer.stores')] as $url) {
            $html = (string) $this->get($url)->assertOk()->getContent();
            $this->assertDoesNotMatchRegularExpression('/18\.546|73\.830[12]/', $html, $url);
        }

        $this->assertDoesNotMatchRegularExpression('/18\.546|73\.830/', (string) json_encode(session()->all()));
    }

    public function test_the_log_of_a_failed_query_has_no_values(): void
    {
        // The live connection's setting, on a database that is there.
        config(['database.connections.probe' => [...config('database.connections.mysql'), 'driver' => 'sqlite', 'database' => ':memory:']]);

        try {
            app('db')->connection('probe')->select('select * from no_such_table where lat > ?', [self::LAT]);
            $this->fail('The query worked.');
        } catch (QueryException $e) {
            $this->assertStringNotContainsString('18.54', $e->getMessage());
        }
    }

    public function test_a_poor_position_is_said_in_one_line(): void
    {
        $this->pressGps(accuracy: 1230);
        Livewire::test(NearbyPlaces::class)->assertSee('Your location is accurate only to about 1.2 km.');

        $this->pressGps(accuracy: 80);
        Livewire::test(NearbyPlaces::class)->assertDontSee('accurate only');
    }

    private function pressGps(mixed $accuracy = null): void
    {
        Livewire::test(LocationPicker::class)->dispatch('use-coordinates', lat: self::LAT, lng: self::LNG, accuracy: $accuracy)->assertHasNoErrors();
    }

    private function location(): CustomerLocation
    {
        return app(CustomerLocation::class);
    }
}
