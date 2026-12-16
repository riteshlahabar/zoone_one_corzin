<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Support\CustomerLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Modules\Customer\Place\Livewire\NearbyPlaces;
use Modules\Customer\Shell\Livewire\LocationPicker;
use Tests\Smoke\Concerns\FakesGooglePlaces;
use Tests\TestCase;

/**
 * What the customer sees on `/places` and `/places/public/{placeId}` with a
 * Google key, without one, and when Google does not answer.
 *
 *   php artisan test --filter=CustomerPublicPlacesSmokeTest
 */
final class CustomerPublicPlacesSmokeTest extends TestCase
{
    use FakesGooglePlaces;
    use RefreshDatabase;

    private const PLACE_ID = 'ChIJ_test-place-0001';

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpGooglePlaces();
    }

    public function test_the_type_query_preselects_the_tab_and_lists_places_with_the_credit(): void
    {
        $this->fakeSearch([$this->googlePlace(self::PLACE_ID, 'City Hospital', [
            'attributions' => [['provider' => 'Data Partner', 'providerUri' => 'https://partner.example'], ['provider' => 'Bad', 'providerUri' => 'javascript:alert(1)']],
        ])]);
        $this->choosePune();

        $this->get(route('customer.places', ['type' => 'hospital']))->assertOk()
            ->assertSeeText('Hospitals nearby')
            ->assertSeeText('City Hospital')
            ->assertSee(route('customer.place.public', ['placeId' => self::PLACE_ID]), false)
            ->assertSee('google.com/maps/dir/?api=1&amp;destination=18.520400%2C73.856700&amp;destination_place_id='.self::PLACE_ID, false)
            ->assertSee('google-maps-logo.svg" alt="Google Maps"', false)
            ->assertSee('href="https://partner.example" target="_blank" rel="nofollow noopener noreferrer"', false)
            ->assertDontSee('javascript:alert', false)
            ->assertDontSee(self::KEY, false);

        $this->assertFileExists(public_path('assets/customer/google-maps-logo.svg'));
    }

    public function test_an_unknown_type_falls_back_to_all_and_never_reaches_google(): void
    {
        $this->fakeSearch([]);
        $this->choosePune();

        Livewire::withQueryParams(['type' => 'casino"]'])->test(NearbyPlaces::class)
            ->assertSet('type', 'all')
            ->call('selectType', 'casino')
            ->assertSet('type', 'all')
            ->set('type', 'casino')
            ->assertHasErrors(['type' => 'in']);

        Http::assertNotSent(fn (Request $r): bool => str_contains($r->body(), 'casino'));
    }

    public function test_the_search_box_filters_in_the_browser_on_public_tabs_only(): void
    {
        Http::fake(['places.googleapis.com/*' => Http::response('{}')]);
        $this->choosePune();

        $this->get(route('customer.places'))->assertSee('wire:model="search"', false)->assertDontSee('wire:model.live.debounce.500ms="search"', false);
        $this->get(route('customer.places', ['type' => 'stores']))->assertSee('wire:model.live.debounce.500ms="search"', false);
    }

    public function test_names_are_escaped(): void
    {
        $this->fakeSearch([$this->googlePlace(self::PLACE_ID, '"><script>alert(1)</script>', ['shortFormattedAddress' => '<img src=x onerror=alert(2)>'])]);
        $this->choosePune();

        $this->get(route('customer.places', ['type' => 'hospital']))->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<img src=x', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_without_a_key_every_type_opens_in_google_maps_and_nothing_is_sent(): void
    {
        config(['places.google.key' => '']);
        Http::fake();
        $this->choosePune();

        $this->get(route('customer.places'))->assertOk()
            ->assertSeeText('See these places on Google Maps')
            ->assertSee('https://www.google.com/maps/search/?api=1&amp;query=Hospitals+near+411001%2C+Pune%2C+Maharashtra', false)
            ->assertSee('query=Petrol+Pumps+near+', false)
            ->assertSee('query=Parking+near+', false)
            ->assertSee('output=embed', false)
            ->assertDontSeeText('Try again')
            ->assertDontSee('role="alert"', false)
            ->assertDontSeeText('Open now');

        $this->get(route('customer.places', ['type' => 'atm']))->assertOk()
            ->assertSee('https://www.google.com/maps?q=ATM+near+411001%2C+Pune%2C+Maharashtra', false)
            ->assertSee('query=ATMs+near+', false)
            ->assertDontSee('query=Petrol+Pumps', false);

        Http::assertNothingSent();
    }

    /** GPS is matched to a pincode by the header picker, so it searches by that pincode's name too. */
    public function test_a_gps_location_searches_by_the_matched_pincode(): void
    {
        config(['places.google.key' => '']);
        Livewire::test(LocationPicker::class)->call('useCoordinates', 18.5204, 73.8567);

        $this->get(route('customer.places', ['type' => 'hospital']))->assertOk()
            ->assertSee('maps?q=Hospital+near+411001%2C+Pune%2C+Maharashtra', false)
            ->assertSee('data-near=" near 411001, Pune, Maharashtra"', false);
    }

    /** No point to measure from: the links and the map still work, and no list is bought. */
    public function test_a_pincode_without_a_point_still_searches_the_right_area(): void
    {
        Http::fake();
        app(CustomerLocation::class)->set('799999');

        $this->get(route('customer.places', ['type' => 'hospital']))->assertOk()
            ->assertSee('maps?q=Hospital+near+799999%2C+India', false)
            ->assertSee('query=Hospitals+near+799999%2C+India', false)
            ->assertDontSeeText('Where should we look?')->assertDontSeeText('Try again');

        Http::assertNothingSent();
    }

    public function test_quota_errors_and_timeouts_keep_the_page_useful(): void
    {
        $this->choosePune();
        Http::fakeSequence()
            ->push(['error' => ['status' => 'RESOURCE_EXHAUSTED']], 429)
            ->push(['error' => ['status' => 'PERMISSION_DENIED']], 403)
            ->whenEmpty(fn () => throw new ConnectionException('timed out'));

        for ($i = 0; $i < 3; $i++) {
            $this->get(route('customer.places', ['type' => 'petrol']))->assertOk()
                ->assertSeeText("Couldn't load the list right now")
                ->assertSee('query=Petrol+Pumps+near+', false)
                ->assertSeeText('Try again');
        }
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

    public function test_the_details_page_shows_a_place(): void
    {
        Http::fake(['places.googleapis.com/v1/places/*' => Http::response($this->googlePlace(self::PLACE_ID, 'City Pharmacy', [
            'primaryType' => 'pharmacy',
            'types' => ['pharmacy', 'store'],
            'formattedAddress' => '1 MG Road, Pune 411001',
            'internationalPhoneNumber' => '+91 20 1234 5678',
            'websiteUri' => 'https://citypharmacy.example',
            'currentOpeningHours' => ['openNow' => true, 'weekdayDescriptions' => ['Monday: 9:00 AM – 9:00 PM']],
        ]))]);

        $this->get(route('customer.place.public', ['placeId' => self::PLACE_ID]))->assertOk()
            ->assertSeeText(['City Pharmacy', '1 MG Road, Pune 411001', 'Monday: 9:00 AM – 9:00 PM', 'Open now'])
            ->assertSee('href="https://citypharmacy.example" target="_blank"', false)
            ->assertSee('tel:+912012345678', false)
            ->assertSee('google-maps-logo.svg', false)
            ->assertDontSee(self::KEY, false);

        Http::assertSent(fn (Request $r): bool => $r->method() === 'GET'
            && str_starts_with($r->url(), 'https://places.googleapis.com/v1/places/'.self::PLACE_ID.'?')
            && ! str_contains($r->url(), self::KEY)
            && $r->header('X-Goog-FieldMask') === ['id,displayName.text,location,formattedAddress,primaryType,types,businessStatus,'
                .'attributions,currentOpeningHours.openNow,currentOpeningHours.weekdayDescriptions,internationalPhoneNumber,websiteUri']);
    }

    public function test_the_details_page_refuses_unknown_places(): void
    {
        Http::fakeSequence()
            ->push(['error' => ['status' => 'NOT_FOUND']], 404)
            ->push($this->googlePlace(self::PLACE_ID, 'A bakery', ['primaryType' => 'bakery', 'types' => ['bakery']]));

        $this->get(route('customer.place.public', ['placeId' => self::PLACE_ID]))->assertNotFound();
        $this->get(route('customer.place.public', ['placeId' => self::PLACE_ID]))->assertNotFound();
        $this->get('/places/public/bad.id!')->assertNotFound();
        Http::assertSentCount(2);
    }

    public function test_the_details_page_without_a_key_or_an_answer_links_to_google_maps(): void
    {
        Http::fake(['places.googleapis.com/*' => Http::response(['error' => ['status' => 'INVALID_ARGUMENT']], 400)]);
        $link = 'https://www.google.com/maps/search/?api=1&amp;query=Place&amp;query_place_id='.self::PLACE_ID;

        $this->get(route('customer.place.public', ['placeId' => self::PLACE_ID]))->assertOk()
            ->assertSeeText("Couldn't load this place right now.")->assertSee($link, false);

        config(['places.google.key' => '']);
        $this->get(route('customer.place.public', ['placeId' => self::PLACE_ID]))->assertOk()
            ->assertSee($link, false)->assertDontSeeText('Try again');
        Http::assertSentCount(1);
    }

    public function test_old_place_links_go_to_the_list(): void
    {
        foreach (['/places/osm/node/123', '/places/osm/way/9', '/places/osm'] as $old) {
            $this->get($old)->assertMovedPermanently()->assertRedirect(route('customer.places'));
        }
    }

    public function test_home_links_to_the_tabs_and_calls_nothing(): void
    {
        Http::fake();
        $this->choosePune();
        $page = $this->get(route('customer.home'))->assertOk();

        foreach (['petrol', 'hospital', 'hotel', 'restaurant', 'ev'] as $type) {
            $page->assertSee(route('customer.places', ['type' => $type]), false);
        }

        Http::assertNothingSent();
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
