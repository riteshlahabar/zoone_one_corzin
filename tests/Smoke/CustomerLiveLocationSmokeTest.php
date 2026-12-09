<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\PincodeCentroid;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Support\CustomerLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Shell\Livewire\LocationPicker;
use Tests\TestCase;

/**
 * "Use my current location" in the header, and the home page's nearby map
 * centred on the chosen location (free Google Maps embed, no API key).
 */
final class CustomerLiveLocationSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        PincodeCentroid::query()->create(['pincode' => '411001', 'lat' => 18.5204, 'lng' => 73.8567, 'city' => 'Pune', 'state' => 'Maharashtra']);
        PincodeCentroid::query()->create(['pincode' => '411018', 'lat' => 18.6298, 'lng' => 73.7997, 'city' => 'Pimpri', 'state' => 'Maharashtra']);
    }

    public function test_the_nearest_pincode_is_found_and_far_points_find_none(): void
    {
        $pincodes = app(PincodeRepositoryContract::class);

        $this->assertSame('411018', $pincodes->nearest(18.62, 73.80)?->pincode);
        $this->assertSame('411001', $pincodes->nearest(18.52, 73.85)?->pincode);
        $this->assertNull($pincodes->nearest(28.61, 77.20));
    }

    public function test_gps_coordinates_set_the_nearest_pincode(): void
    {
        Livewire::test(LocationPicker::class)
            ->dispatch('use-coordinates', lat: 18.6301, lng: 73.80)
            ->assertHasNoErrors();

        $this->assertSame('411018', app(CustomerLocation::class)->pincode());
    }

    public function test_an_area_outside_the_dataset_or_bad_input_is_refused_on_the_pincode_field(): void
    {
        Livewire::test(LocationPicker::class)
            ->call('useCoordinates', 28.61, 77.20)
            ->assertHasErrors('pincode')
            ->assertSee('We do not serve your current area yet.');

        Livewire::test(LocationPicker::class)
            ->call('useCoordinates', 'abc', 999)
            ->assertHasErrors('pincode')
            ->assertSee('We could not read your location.');

        $this->assertNull(app(CustomerLocation::class)->pincode());
    }

    public function test_the_header_offers_the_gps_button(): void
    {
        Livewire::test(LocationPicker::class)->call('toggle')
            ->assertSee('Use my current location')
            ->assertSee('zoUseMyLocation', false);
    }

    public function test_the_nearby_map_centres_on_the_chosen_location(): void
    {
        app(CustomerLocation::class)->set('411001');

        $this->get(route('customer.home'))->assertOk()
            ->assertSee('data-near="18.5204,73.8567"', false)
            ->assertSee('places%20near%2018.5204%2C73.8567', false)
            ->assertSee('data-place-query="petrol pump"', false)
            ->assertSee('onclick="exploreNearby(this)"', false)
            ->assertDontSee('Nearby places are not connected yet.');
    }

    public function test_without_a_location_the_rows_ask_for_one(): void
    {
        $this->get(route('customer.home'))->assertOk()
            ->assertSee('data-near=""', false)
            ->assertSee('SET YOUR LOCATION')
            ->assertDontSee('Nearby places are not connected yet.');
    }
}
