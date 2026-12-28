<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\Category;
use App\Models\PincodeCentroid;
use App\Models\Place;
use App\Places\NearbyListing;
use App\Repositories\Contracts\NearbyPlaceRepositoryContract;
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
 * With a location, /places and the home map show only what is inside the
 * chosen distance. Else an empty state says why: no card, no pin, no count.
 *
 *   php artisan test --filter=NearbyOnlyInRadiusSmokeTest
 */
final class NearbyOnlyInRadiusSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use PlacesThingsAtDistances;
    use RefreshDatabase;

    private const HERE = '411001';

    private const CENTRE = [18.5204, 73.8567];

    private const NO_PINS = 'data-pins="[]"';

    /** The map looks at the customer's pincode. */
    private const CENTRED = 'data-centre="{&quot;lat&quot;:18.5204,&quot;lng&quot;:73.8567}"';

    private Category $clinics;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('only-near');
        $this->clinics = Category::query()->create(['name' => 'Clinics', 'slug' => 'clinics', 'business_type' => 'service', 'sort_order' => 1, 'is_active' => true]);
        PincodeCentroid::query()->create(['pincode' => self::HERE, 'lat' => self::CENTRE[0], 'lng' => self::CENTRE[1], 'city' => 'Pune', 'state' => 'Maharashtra']);
        // Delhi, 1,170 km away.
        $this->store->update(['pincode' => '110001', 'lat' => '28.6330000', 'lng' => '77.2190000']);
        app(CustomerLocation::class)->set(self::HERE);
    }

    public function test_just_inside_is_listed_and_just_outside_is_not(): void
    {
        $this->both('Inside', 4.99);
        $this->both('Outside', 5.01);

        $this->open()->assertSee('Inside Clinic')->assertSee('Inside Store')->assertSee('2 places found.')
            ->assertDontSee('Outside Clinic')->assertDontSee('Outside Store')->assertDontSee('Nothing within')
            ->set('withinKm', 10)->assertSee('Outside Clinic')->assertSee('Outside Store')->assertSee('4 places found.')
            ->set('withinKm', 2)->assertSeeText('Nothing within 2 km of pincode 411001. Try a bigger distance.')->assertDontSee('Inside');
    }

    public function test_every_tab_is_empty_when_everything_is_too_far(): void
    {
        $this->both('Outside', 5.01);

        foreach (['all' => 'Nothing', 'stores' => 'No stores', 'clinics' => 'No clinics', $this->marketplaceCategory->slug => 'No '] as $tab => $none) {
            $this->assertEmpty5km($this->open($tab), $none)->assertSeeText('5 km of pincode 411001. Try a bigger distance.');
        }

        // The category stays a tab, so a bigger distance can still find it.
        $this->open()->assertSee("selectType('clinics')", false);
    }

    public function test_a_search_or_open_now_with_only_far_matches_says_it_is_the_reason(): void
    {
        $this->both('Outside', 5.01);
        $this->placeAt('Inside Clinic', $this->pointAt(...self::CENTRE, km: 1), $this->clinics);
        $hours = fn (string $name) => collect(range(1, 7))->each(fn (int $weekday) => Place::query()->where('name', $name)->sole()->weeklyHours()
            ->create(['weekday' => $weekday, 'opens_at' => '00:00:00', 'closes_at' => '23:59:59', 'is_closed' => false]));
        $hours('Outside Clinic');
        $wider = 'Try a bigger distance, or clear the filters.';

        foreach (['all' => 'No places', 'stores' => 'No stores', 'clinics' => 'No clinics'] as $tab => $none) {
            $page = $this->open($tab)->set('search', 'outside')->assertSeeText("{$none} within 5 km of pincode 411001 match your search. {$wider}");
            $this->assertEmpty5km($page, $none)->set('openNow', true)->assertSeeText("{$none} within 5 km of pincode 411001 match your filters. {$wider}");
        }

        $this->assertEmpty5km($this->open()->set('openNow', true), 'No places')->assertSeeText("No places within 5 km of pincode 411001 are open now. {$wider}")
            ->set('withinKm', 10)->assertSee('Outside Clinic')->assertDontSee('Inside Clinic');
        $this->assertEmpty5km($this->open('stores')->call('selectVertical', 'food'), 'No stores')->assertSeeText('match your filters.');
    }

    public function test_the_largest_distance_suggests_no_bigger_one(): void
    {
        $this->both('Outside', 25.1);

        $this->open()->set('withinKm', 25)->assertSeeText('Nothing within 25 km of pincode 411001.')->assertDontSee('Try a')
            ->set('search', 'outside')->assertSeeText('No places within 25 km of pincode 411001 match your search. Try clearing the filters.')
            ->assertDontSee('bigger distance');
    }

    public function test_the_pages_count_only_what_is_inside(): void
    {
        foreach (range(1, 9) as $i) {
            $this->placeAt("Near {$i}", $this->pointAt(...self::CENTRE, km: $i * 0.5), $this->clinics);
            $this->placeAt("Far {$i}", $this->pointAt(...self::CENTRE, km: 5 + $i), $this->clinics);
        }

        $found = app(NearbyListing::class)->look(self::HERE, 8, 2);
        $this->assertSame([9, 2, 9], [$found->rows->total(), $found->rows->lastPage(), $found->onMap->count()]);
        $this->open()->assertSee('9 places found.')->assertSee('Page 1 of 2')->call('nextPage')->assertSee('Near 9')->assertDontSee('Far 1');
    }

    public function test_the_home_map_shows_only_what_is_inside(): void
    {
        $this->both('Outside', 5.01);

        $this->get(route('customer.home'))->assertOk()
            ->assertSeeTextInOrder(['Nothing within 5 km of pincode 411001.', 'Try a bigger distance.'])
            ->assertSee(self::NO_PINS, false)->assertSee(self::CENTRED, false)->assertDontSee('Outside Clinic');

        app(CustomerLocation::class)->set(self::HERE, MapPoint::reported(...$this->pointAt(...self::CENTRE, km: 4, bearing: 150)));
        $this->get(route('customer.home'))->assertOk()->assertSeeText('Nothing within 5 km of your location.')->assertSee(self::NO_PINS, false);

        $this->both('Inside', 2);
        app(CustomerLocation::class)->set(self::HERE);
        $this->get(route('customer.home'))->assertOk()->assertSeeText('2 places around Pune')->assertSee('Inside Clinic')
            ->assertDontSee('Outside Clinic')->assertDontSee('Nothing within');

        app(CustomerLocation::class)->forget();
        $this->get(route('customer.home'))->assertOk()->assertSee('Outside Clinic')->assertSee('Smoke Kitchen');
    }

    public function test_the_strip_of_a_shop_page_stays_in_a_pincode_that_cannot_be_measured(): void
    {
        PincodeCentroid::query()->create(['pincode' => '560099', 'city' => 'Bengaluru', 'state' => 'Karnataka']);
        $this->storeAt('Elsewhere Store', self::CENTRE)->forceFill(['covers_all_india' => true])->save();
        $this->storeAt('Own Store', null, '560099');

        $names = fn (?string $pincode): array => app(NearbyPlaceRepositoryContract::class)->alsoNearby($this->store, $pincode, 5)
            ->map(fn (NearbyPlace $p): string => $p->store->store_name)->all();

        $this->assertSame(['Own Store'], $names('560099'));
        $this->assertSame(['Elsewhere Store', 'Own Store'], $names(null));
    }

    /** A clinic of the admin's and a store, `$km` from the centre of the pincode. */
    private function both(string $name, float $km): void
    {
        $this->placeAt("{$name} Clinic", $this->pointAt(...self::CENTRE, km: $km, bearing: 60), $this->clinics);
        $this->storeAt("{$name} Store", $this->pointAt(...self::CENTRE, km: $km, bearing: 240));
    }

    private function open(string $tab = 'all'): Testable
    {
        return Livewire::withQueryParams(['type' => $tab])->test(NearbyPlaces::class);
    }

    /** The empty state and a usable map, with no card, pin or count. */
    private function assertEmpty5km(Testable $page, string $none): Testable
    {
        return $page->assertSeeText($none)->assertSee(self::NO_PINS, false)->assertSee(self::CENTRED, false)
            ->assertDontSee('Outside Clinic')->assertDontSee('Outside Store')->assertDontSee('Smoke Kitchen')->assertDontSee(' found.')->assertDontSee('Page 1 of');
    }
}
