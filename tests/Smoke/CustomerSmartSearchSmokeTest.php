<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\Category;
use App\Models\Place;
use App\Support\CustomerLocation;
use Database\Seeders\PincodeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * Whole sentences in the header search. Single words are CustomerSearchSmokeTest;
 * the words themselves are Tests\Unit\SearchQueryTest.
 */
final class CustomerSmartSearchSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('smart-search');
        Category::query()->whereKey($this->marketplaceCategory->id)->update(['name' => 'Clothing']);
        $this->makePublishedItem('Cotton Saree');
    }

    public function test_a_sentence_and_a_synonym_find_the_shop_and_its_items(): void
    {
        foreach (['Clothing Shop Near Me', 'clothes', 'garments in Pune', 'कपडे दुकान'] as $term) {
            $this->search($term)->assertOk()->assertSeeText('Smoke Kitchen')->assertSeeText('Cotton Saree');
        }
    }

    public function test_near_me_without_a_location_asks_for_one(): void
    {
        $ask = 'Choose your location to see the nearest shops';

        $this->search('clothing near me')->assertSeeText($ask);
        $this->search('clothing')->assertDontSeeText($ask);

        $this->seed(PincodeSeeder::class);
        $this->withSession([CustomerLocation::SESSION_KEY => '411001'])->search('clothing near me')
            ->assertDontSeeText($ask)->assertSeeText('away');
    }

    public function test_the_kind_that_is_named_comes_first(): void
    {
        $stores = '<h2>Stores</h2>';
        $products = '<h2>Products</h2>';

        $this->search('clothing shop')->assertSeeInOrder([$stores, $products], false);
        $this->search('clothing')->assertSeeInOrder([$products, $stores], false);
    }

    public function test_an_apostrophe_may_be_left_out(): void
    {
        $this->store->forceFill(['store_name' => "D'Souza Bakery"])->save();

        foreach (['dsouza', 'd souza', "D'Souza"] as $term) {
            $this->search($term, 'store')->assertSeeText('Showing 1 of 1')->assertSeeText("D'Souza Bakery");
            $this->get(route('customer.stores', ['q' => $term]))->assertSeeText("D'Souza Bakery");
        }
    }

    public function test_shops_near_me_lists_stores_and_hides_unpublished_ones(): void
    {
        $this->search('shops near me', 'store')->assertSeeText('Smoke Kitchen');

        $this->store->forceFill(['is_published' => false])->save();
        $this->search('shops near me', 'store')->assertDontSeeText('Smoke Kitchen');
    }

    public function test_an_active_nearby_place_is_a_result(): void
    {
        $place = Place::query()->create([
            'name' => 'Ruby Hospital', 'category_id' => $this->marketplaceCategory->id, 'address_line' => '1 Camp Road',
            'area' => 'Camp', 'city' => 'Pune', 'district' => 'Pune', 'state' => 'Maharashtra', 'pincode' => '411001',
            'lat' => 18.52, 'lng' => 73.85, 'is_active' => true,
        ]);

        $this->search('hospital near me')->assertSeeText('Ruby Hospital')
            ->assertSee(route('customer.place.listed', ['id' => $place->id]), false);

        $place->update(['is_active' => false]);
        $this->search('hospital near me')->assertDontSeeText('Ruby Hospital');
    }

    public function test_no_match_offers_shops_and_categories(): void
    {
        $this->search('zzzz')->assertSeeText('Nothing matches “zzzz”')->assertSeeText('Browse a category')
            ->assertSeeText('Clothing')->assertSeeText('Smoke Kitchen');
    }

    private function search(string $term, string $group = ''): TestResponse
    {
        return $this->get(route('customer.search', ['q' => $term, 'in' => $group]));
    }
}
