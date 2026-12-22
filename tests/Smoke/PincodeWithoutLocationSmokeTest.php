<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Order\Data\PlaceOrderData;
use App\Actions\Order\PlaceOrderAction;
use App\Models\PincodeCentroid;
use App\Repositories\Contracts\NearbyPlaceRepositoryContract;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Serviceability\ServiceabilityChecker;
use App\Support\CustomerLocation;
use App\Support\GstSupply;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\PendingCommand;
use Livewire\Livewire;
use Modules\Admin\Seller\Livewire\SellerZoneForm;
use Modules\Customer\Offer\Support\OfferAudience;
use Modules\Customer\Service\Support\ProviderFacts;
use Modules\Seller\Store\Livewire\StoreProfileForm;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * A pincode and a store with no map location: every screen works, none shows
 * a distance, and the official list supplies the location later.
 *
 *   php artisan test --filter=PincodeWithoutLocationSmokeTest
 */
final class PincodeWithoutLocationSmokeTest extends TestCase
{
    use BuildsACustomerBasket, RefreshDatabase;

    private const NEW = '560099';

    private string $file = '';

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('no-location');
        PincodeCentroid::query()->create(['pincode' => '411001', 'lat' => 18.5204, 'lng' => 73.8567, 'city' => 'Pune', 'state' => 'Maharashtra']);
        PincodeCentroid::query()->create(['pincode' => self::NEW, 'city' => 'Bengaluru', 'state' => 'Karnataka']);
        $this->store->update(['pincode' => self::NEW, 'state' => 'Karnataka', 'lat' => null, 'lng' => null]);
    }

    protected function tearDown(): void
    {
        if ($this->file !== '') {
            @unlink($this->file);
        }

        parent::tearDown();
    }

    public function test_storefront_screens_work_and_show_no_distance(): void
    {
        $this->makePublishedItem('Ragi Cookies');
        $this->store->forceFill(['covers_all_india' => true])->save();

        // The customer at the pincode without a location, then at a placed one.
        foreach ([self::NEW, '411001'] as $pincode) {
            app(CustomerLocation::class)->set($pincode);

            foreach ([
                route('customer.home'), route('customer.stores'), route('customer.places'),
                route('customer.places', ['type' => 'stores']), route('customer.store', ['id' => $this->store->id]),
                route('customer.place', ['id' => $this->store->id]), route('customer.offers'), route('customer.services'),
                route('customer.search', ['q' => $pincode]),
            ] as $url) {
                $html = (string) $this->get($url)->assertOk()->getContent();
                $this->assertDoesNotMatchRegularExpression('/[\d.,]+ k?m away|Under 1 km|(query|destination)=(0|%2C)/', $html, $url);
                $this->assertStringNotContainsString('0.0000,0.0000', $html, $url);
            }

            $this->assertNull(app(OfferAudience::class)->distanceTo($this->store));
            $this->assertSame([], app(ProviderFacts::class)->forSellers(collect([$this->store]))['distances']);
            $this->assertNull(app(NearbyPlaceRepositoryContract::class)->find((int) $this->store->id, $pincode)?->distanceLabel());
        }

        $this->assertNull(app(ServiceabilityChecker::class)->distanceKm($this->store, 12.97, 77.59));
        $this->assertStringStartsWith('Smoke Kitchen, ', $this->store->mapQuery(), 'Directions go to the address.');
    }

    public function test_places_lists_the_stores_of_an_unplaced_pincode_by_name(): void
    {
        $page = app(NearbyPlaceRepositoryContract::class)->page(['pincode' => self::NEW, 'sort' => 'nearest'], 10, 1)->rows;

        $this->assertSame([$this->store->id], $page->getCollection()->map(fn ($p) => $p->store->id)->all());
        $this->assertNull($page->getCollection()->first()->distanceKm);
    }

    public function test_gps_never_lands_on_an_unplaced_pincode(): void
    {
        $pincodes = app(PincodeRepositoryContract::class);

        $this->assertSame('411001', $pincodes->nearest(18.52, 73.85)?->pincode);
        $this->assertNull($pincodes->nearest(0.0, 0.0));
    }

    public function test_checkout_and_gst_use_the_pincodes_state_not_its_location(): void
    {
        $gst = app(GstSupply::class);
        $this->assertSame([GstSupply::INTRA, GstSupply::INTER], [$gst->for($this->store, self::NEW), $gst->for($this->store, '411001')]);

        $cart = $this->addToBasket($this->makePublishedItem('Ragi Cookies', '200'), 2);
        $address = $this->makeAddress(['pincode' => self::NEW, 'city' => 'Bengaluru', 'state' => 'Karnataka', 'lat' => '', 'lng' => '']);
        app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart, $address));

        $this->assertDatabaseHas('orders', ['seller_id' => $this->store->id]);
    }

    public function test_the_location_forms_do_not_demand_a_location_the_store_never_had(): void
    {
        Livewire::actingAs($this->owner)->test(StoreProfileForm::class)
            ->assertSet('form.lat', '')->call('submit')->assertHasNoErrors()
            ->set('form.lat', '12.97')->call('submit')->assertHasErrors(['form.lng' => 'required_with']);
        $this->assertFalse($this->store->refresh()->hasLocation());

        Livewire::actingAs($this->marketplaceAdmin)->test(SellerZoneForm::class, ['id' => $this->store->id])
            ->assertSet('form.lat', '')->call('submit')->assertHasNoErrors();
        $this->get(route('admin.seller.review', ['id' => $this->store->id]))->assertOk()->assertSeeText('No map location yet');

        Livewire::actingAs($this->owner)->test(StoreProfileForm::class)
            ->set('form.lat', '12.97')->set('form.lng', '77.59')->call('submit')->assertHasNoErrors()
            ->set('form.lat', '')->call('submit')->assertHasErrors(['form.lat' => 'required']);
    }

    public function test_the_official_list_fills_in_the_pincode_and_stores_without_a_location(): void
    {
        $placed = $this->makeRivalStore('no-location');
        $placed->update(['pincode' => self::NEW, 'lat' => '12.9000', 'lng' => '77.6000']);

        // Four offices: a wrong district once, a point in the sea, one far away.
        $this->import([
            [self::NEW, 'BENGALURU URBAN', 'KARNATAKA', '12.8450', '77.6600'],
            [self::NEW, 'BENGALURU URBAN', 'KARNATAKA', '12.8460', '77.6610'],
            [self::NEW, 'KOLAR', 'KARNATAKA', '25.1000', '85.2000'],
            [self::NEW, 'BENGALURU URBAN', 'KARNATAKA', '0', '0'],
            ['411001', 'PUNE', 'MAHARASHTRA', 'NA', 'NA'],
            ['900056', 'NA', 'NA', 'NA', 'NA'],
        ])->expectsOutputToContain('Not a state or union territory: NA (1 rows skipped)')
            ->expectsOutputToContain('Stores given a map location: 1')->assertSuccessful()->run();

        $row = PincodeCentroid::query()->findOrFail(self::NEW);
        $this->assertSame(['Bengaluru Urban', 12.846, 77.661], [$row->city, $row->lat, $row->lng]);
        $this->assertSame('12.8460000', $this->store->refresh()->lat);
        $this->assertSame('12.9000000', $placed->refresh()->lat, 'A store that had a location keeps it.');
        $this->assertSame(18.5204, PincodeCentroid::query()->findOrFail('411001')->lat, 'A list without a point removes none.');
        $this->assertNull(PincodeCentroid::query()->find('900056'));
    }

    public function test_the_migration_can_be_rolled_back_and_run_again_without_losing_a_pincode(): void
    {
        $migration = require database_path('migrations/2026_12_16_000001_make_pincode_location_optional.php');

        $migration->down();
        $this->assertSame(2, DB::table('pincodes')->count());
        $migration->up();

        $this->assertNull(PincodeCentroid::query()->findOrFail(self::NEW)->lat);
        $this->assertSame(18.5204, PincodeCentroid::query()->findOrFail('411001')->lat);
    }

    /** @param list<array{0: string, 1: string, 2: string, 3: string, 4: string}> $rows */
    private function import(array $rows): PendingCommand
    {
        $this->file = (string) tempnam(sys_get_temp_dir(), 'pin');
        $out = fopen($this->file, 'wb');
        fputcsv($out, ['officename', 'pincode', 'district', 'statename', 'latitude', 'longitude'], escape: '');

        foreach ($rows as $row) {
            fputcsv($out, ['Office', ...$row], escape: '');
        }

        fclose($out);

        return $this->artisan('pincodes:import', ['file' => $this->file]);
    }
}
