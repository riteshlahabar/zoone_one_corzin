<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\PincodeCentroid;
use App\Support\CustomerLocation;
use Database\Seeders\PincodeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Seller\Store\Livewire\SalesCoverage;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * Delivery Areas dropdowns (owner, 22/12/2026): State → City → Pincode with
 * ticks, an "All" tick each, the cascade, the level each choice saves at,
 * saved areas loading back, and all India switching the dropdowns off.
 *
 * Seeded list: Pune, Pimpri-Chinchwad, Mumbai (Maharashtra), New Delhi (Delhi).
 * The fixture store sits at 411001.
 *
 *   php artisan test --filter=SellerAreaDropdownsSmokeTest
 */
final class SellerAreaDropdownsSmokeTest extends TestCase
{
    use BuildsACustomerBasket, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('area-dropdowns');
        $this->seed(PincodeSeeder::class);
        $this->store->coverages()->delete();
    }

    public function test_cities_are_only_of_the_ticked_states_and_pincodes_only_of_the_ticked_cities(): void
    {
        $screen = $this->screen()->assertSet('states', [])
            ->set('states', ['Maharashtra'])
            ->assertSet('allCities', ['Maharashtra'])
            ->assertSee(['value="Maharashtra|Pune"', 'value="Maharashtra|Mumbai"'], false)
            ->assertDontSee('value="Delhi|New Delhi"', false)
            ->assertSee('All (3)');

        $screen->set('cities', ['Maharashtra|Pune'])
            ->assertSet('allCities', [])->assertSet('allPincodes', ['Maharashtra|Pune'])
            ->assertSee(['411001 · Pune', '411004 · Pune'])->assertDontSee('411017 · Pimpri-Chinchwad');

        $screen->set('pincodes', ['Maharashtra|Pune|411004'])->assertSet('allPincodes', []);
    }

    public function test_unticking_a_state_or_a_city_clears_what_is_under_it(): void
    {
        $screen = $this->screen()->set('states', ['Maharashtra', 'Delhi'])
            ->set('cities', ['Maharashtra|Pune', 'Maharashtra|Mumbai'])
            ->set('pincodes', ['Maharashtra|Pune|411004'])
            ->assertSet('allCities', ['Delhi']);

        $screen->set('cities', ['Maharashtra|Pune'])->assertSet('allPincodes', [])->assertSet('pincodes', ['Maharashtra|Pune|411004']);
        $screen->set('cities', ['Maharashtra|Mumbai'])->assertSet('pincodes', [])->assertSet('allPincodes', ['Maharashtra|Mumbai']);
        $screen->set('states', ['Delhi'])->assertSet('cities', [])->assertSet('allPincodes', [])->assertSet('allCities', ['Delhi']);
    }

    public function test_all_and_specific_picks_save_at_the_right_level(): void
    {
        $this->screen()->set('states', ['Maharashtra'])->call('save')->assertHasNoErrors();
        $this->assertRows([['state', 'Maharashtra', null, null]]);

        $this->screen()->set('states', ['Maharashtra'])->set('cities', ['Maharashtra|Pune', 'Maharashtra|Mumbai'])->call('save')->assertHasNoErrors();
        $this->assertRows([['city', 'Maharashtra', 'Mumbai', null], ['city', 'Maharashtra', 'Pune', null]]);

        $this->screen()->set('states', ['Maharashtra'])->set('cities', ['Maharashtra|Pune'])
            ->set('pincodes', ['Maharashtra|Pune|411001', 'Maharashtra|Pune|411004'])->call('save')->assertHasNoErrors();
        $this->assertRows([['pincode', 'Maharashtra', 'Pune', '411001'], ['pincode', 'Maharashtra', 'Pune', '411004']]);

        $this->assertServedAt('411004');
        $this->assertServedAt('411014', false);
        $this->assertServedAt('400001', false);
    }

    public function test_the_all_ticks_at_the_top(): void
    {
        $screen = $this->screen()->call('tickAll', 'states')->assertCount('states', 36)->assertCount('allCities', 36)
            ->call('tickAll', 'states')->assertSet('states', [])
            ->set('states', ['Maharashtra'])->set('cities', ['Maharashtra|Pune'])
            ->call('tickAll', 'cities')->assertSet('allCities', ['Maharashtra'])->assertSet('cities', []);

        $screen->call('tickAll', 'cities')->assertSet('allCities', [])
            ->call('save')->assertHasErrors('cities')->assertSee('Choose the cities of Maharashtra, or tick All.')
            ->assertDispatched('crud-focus-invalid', field: 'cities');

        $screen->set('cities', ['Maharashtra|Pune'])->call('tickAll', 'pincodes')->assertSet('allPincodes', [])
            ->call('save')->assertHasErrors('pincodes')->assertSee('Choose the pincodes of Pune, or tick All.');
        $this->assertSame(0, $this->store->coverages()->count());
    }

    public function test_saved_areas_load_back_into_the_dropdowns(): void
    {
        $this->addRow('state', 'Delhi');
        $this->addRow('city', 'Maharashtra', 'Pimpri-Chinchwad');
        $this->addRow('pincode', 'Maharashtra', 'Pune', '411004');

        $this->screen()
            ->assertSet('states', ['Delhi', 'Maharashtra'])->assertSet('allCities', ['Delhi'])
            ->assertSet('cities', ['Maharashtra|Pimpri-Chinchwad', 'Maharashtra|Pune'])
            ->assertSet('allPincodes', ['Maharashtra|Pimpri-Chinchwad'])->assertSet('pincodes', ['Maharashtra|Pune|411004'])
            ->assertSee(['Delhi, Maharashtra', 'All of Delhi, Pimpri-Chinchwad, Pune', 'All of Pimpri-Chinchwad, 411004'])
            ->call('save')->assertHasNoErrors();

        $this->assertSame(3, $this->store->coverages()->count());
    }

    public function test_a_saved_city_no_longer_in_the_list_is_shown_and_refused_until_replaced(): void
    {
        $this->addRow('city', 'Maharashtra', 'Baramati');

        $screen = $this->screen()->assertSet('cities', ['Maharashtra|Baramati'])
            ->assertSee('is no longer a city in our list')->assertSee('Baramati (no longer in our list)')
            ->call('save')->assertHasErrors('cities')->assertSee('Baramati, Maharashtra is not a city in our list.');
        $this->assertSame(1, $this->store->coverages()->count(), 'Kept until the seller saves a choice.');

        $screen->set('cities', ['Maharashtra|Pune'])->call('save')->assertHasNoErrors();
        $this->assertRows([['city', 'Maharashtra', 'Pune', null]]);
    }

    public function test_all_india_switches_the_dropdowns_off_and_saves_only_all_india(): void
    {
        $screen = $this->screen()->set('states', ['Maharashtra'])->set('allIndia', true);

        foreach (['states', 'cities', 'pincodes'] as $field) {
            $this->assertMatchesRegularExpression('/<button[^>]*id="coverage-'.$field.'"[^>]*disabled/', $screen->html());
        }

        $screen->call('save')->assertHasNoErrors();
        $this->assertTrue($this->store->refresh()->covers_all_india);
        $this->assertSame(0, $this->store->coverages()->count());

        $this->assertDoesNotMatchRegularExpression('/<button[^>]*id="coverage-states"[^>]*disabled/', $this->screen()->set('allIndia', false)->html());
    }

    public function test_picks_outside_the_list_are_refused(): void
    {
        $this->screen()->set('states', ['Narnia'])->call('save')->assertHasErrors('states.0');
        $this->screen()->set('states', ['Maharashtra'])->set('cities', ['Maharashtra|Atlantis'])->call('save')->assertHasErrors('cities');
        $this->screen()->set('states', ['Maharashtra'])->set('cities', ['Maharashtra|Pune'])
            ->set('pincodes', ['Maharashtra|Pune|999999'])->call('save')->assertHasErrors('pincodes');
        $this->screen()->set('pincodeTerm', '411004')->assertSee('is already in our list')
            ->call('addNewPincode')->assertHasErrors('pincodeTerm');

        $this->assertSame(0, $this->store->coverages()->count());
    }

    /* ------------------------------------------------------------ helpers */

    private function screen(): Testable
    {
        return Livewire::actingAs($this->owner)->test(SalesCoverage::class);
    }

    private function addRow(string $level, string $state, ?string $city = null, ?string $pincode = null): void
    {
        $this->store->coverages()->create(['level' => $level, 'state' => $state, 'city' => $city, 'pincode' => $pincode]);
    }

    /** @param list<array{0: string, 1: string, 2: ?string, 3: ?string}> $expected */
    private function assertRows(array $expected): void
    {
        $rows = $this->store->coverages()->orderBy('level')->orderBy('city')->orderBy('pincode')->get()
            ->map(fn ($row): array => [$row->level->value, $row->state, $row->city, $row->pincode])->all();

        $this->assertSame($expected, $rows);
    }

    /** What a customer who chose `$pincode` sees on the stores page. */
    private function assertServedAt(string $pincode, bool $served = true): void
    {
        $this->assertNotNull(PincodeCentroid::query()->find($pincode));
        $page = $this->withSession([CustomerLocation::SESSION_KEY => $pincode])->get(route('customer.stores'))->assertOk();

        $served ? $page->assertSeeText('Smoke Kitchen') : $page->assertDontSeeText('Smoke Kitchen');
    }
}
