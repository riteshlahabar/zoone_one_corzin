<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Enums\ServicePriceType;
use App\Models\Seller;
use App\Support\CustomerLocation;
use Database\Seeders\PincodeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\Customer\Service\Livewire\ProviderSelection;
use Modules\Customer\Service\Livewire\ServiceDirectory;
use Tests\Smoke\Booking\Concerns\BooksSeveralServices;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Booking\Concerns\ReadsServiceCards;
use Tests\TestCase;

/**
 * Search, filters, sorting, location and paging of the cards on /services and
 * /services/category/{category}: each answers for one service, not for a shop.
 *
 *   php artisan test --filter=ServiceCardsFilterSmokeTest
 */
final class ServiceCardsFilterSmokeTest extends TestCase
{
    use BooksSeveralServices;
    use BuildsAServiceProvider;
    use ReadsServiceCards;
    use RefreshDatabase;

    private const IN_CATEGORY = ['category' => 'home-cleaning'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildServiceProvider('card-filters');
    }

    public function test_the_search_finds_a_service_by_its_name_and_by_its_shop(): void
    {
        $this->priced('Window Wash', '250');
        $this->rivalService(); // "Rival Cleaning" of "Rival Shop"

        $this->assertSame(['Window Wash'], $this->directory(['search' => 'window']));
        $this->assertSame(['Rival Cleaning', 'Deep Home Cleaning'], $this->directory(['search' => 'cleaning']));
        $this->assertSame(['Deep Home Cleaning', 'Window Wash'], $this->directory(['search' => 'smoke kitchen']));
        $this->assertSame(['Window Wash'], $this->directory(['search' => 'smoke window']));
        $this->assertSame([], $this->directory(['search' => 'rival window']));
        $this->assertSame([], $this->directory(['search' => '%']));
        Livewire::test(ServiceDirectory::class)->set('search', 'nothing like it')
            ->assertSeeText('No services match')->assertSeeText('0 services');
    }

    public function test_a_category_shows_its_services_only_with_those_of_its_subcategories(): void
    {
        $this->buildSofaCleaning();

        $this->assertSame(['Sofa Cleaning'], $this->directory(['categoryIds' => [$this->upholstery->id]]));
        $this->assertSame(['Sofa Cleaning'], $this->directory(['categoryIds' => [$this->upholstery->parent_id]]));
        $this->assertSame(['Deep Home Cleaning'], $this->directory(['categoryIds' => [$this->marketplaceCategory->id]]));
        $this->assertSame(['Deep Home Cleaning', 'Sofa Cleaning'], $this->directory(['categoryIds' => [$this->marketplaceCategory->id, $this->upholstery->id]]));

        $this->assertSame(['Deep Home Cleaning'], $this->category([]));
        $this->assertSame(['Sofa Cleaning'], $this->namesIn(Livewire::test(ProviderSelection::class, ['category' => 'furniture'])->html()));
    }

    /** The price its card shows, not the ₹900 of its package or another service's. */
    public function test_the_price_filter_and_sorting_use_the_services_own_price(): void
    {
        $this->priced('Middle', '500');
        $this->priced('Cheapest', '99.50');
        $this->priced('On Quotation', '600')->forceFill(['price_type' => ServicePriceType::Quotation->value, 'selling_price' => '0'])->save();

        $this->assertSame(['Cheapest', 'Middle'], $this->directory(['maxPrice' => '500']));
        $this->assertSame(['Deep Home Cleaning', 'Middle'], $this->directory(['minPrice' => '100']));
        $this->assertSame(['Middle'], $this->directory(['minPrice' => '100', 'maxPrice' => '1498']));
        $this->assertSame([], $this->directory(['maxPrice' => '99']));

        // A service without a price comes first or last, as it did.
        $cheapestFirst = ['On Quotation', 'Cheapest', 'Middle', 'Deep Home Cleaning'];
        $this->assertSame($cheapestFirst, $this->directory(['sort' => 'price_asc']));
        $this->assertSame(array_reverse($cheapestFirst), $this->directory(['sort' => 'price_desc']));
        $this->assertSame($cheapestFirst, $this->category(['sort' => 'price_asc']));
        $this->assertSame($cheapestFirst, $this->namesIn(Livewire::test(ProviderSelection::class, self::IN_CATEGORY)->call('setChip', 'budget')->html()));
    }

    public function test_the_rating_is_the_shops(): void
    {
        $rival = $this->rivalService()->seller;
        $this->priced('Window Wash', '250');
        $this->rate($this->store, 4);
        $this->rate($rival, 5);
        $this->rate($rival, 4); // 4.5
        $this->rate($rival, 1, 'pending'); // not shown, not counted
        $all = ['Rival Cleaning', 'Deep Home Cleaning', 'Window Wash'];

        foreach ([[0, $all], [4, $all], [4.5, ['Rival Cleaning']]] as [$stars, $names]) {
            $this->assertSame($names, $this->directory(['minRating' => $stars]));
        }
        foreach (['recommended', 'rating'] as $sort) {
            $this->assertSame($all, $this->directory(['sort' => $sort]));
            $this->assertSame($all, $this->category(['sort' => $sort]));
        }

        $top = Livewire::test(ProviderSelection::class, self::IN_CATEGORY)->call('setChip', 'top')->assertSeeText('1 service found')->assertSeeText('TOP RATED');
        $this->assertSame(['Rival Cleaning'], $this->namesIn($top->html()));
        $this->assertStringContainsString('★ 4.5', $this->cardOf($this->servicesPage(), 'Rival Cleaning')->textContent);
        $this->assertStringContainsString('★ 4.0', $this->cardOf($this->servicesPage(), 'Window Wash')->textContent);
    }

    /** The rival has no slots; closing the shop takes all of its services away. */
    public function test_available_today_asks_the_shop_of_each_service(): void
    {
        $this->rivalService();
        $this->priced('Window Wash', '250');
        $today = fn (): array => $this->directory(['today' => true]);
        $chip = fn (): array => $this->namesIn(Livewire::test(ProviderSelection::class, self::IN_CATEGORY)->call('setChip', 'today')->html());

        $this->assertCount(3, $this->directory([]));
        $this->assertSame(['Deep Home Cleaning', 'Window Wash'], $today());
        $this->assertSame(['Deep Home Cleaning', 'Window Wash'], $chip());

        $this->store->forceFill(['is_open' => false])->save();
        $this->assertSame([], $today());
        $this->assertSame([], $chip());
    }

    public function test_the_chosen_location_keeps_services_of_shops_serving_it(): void
    {
        $this->seed(PincodeSeeder::class);
        $this->priced('Window Wash', '250');

        foreach ([$this->servicesPage(), $this->categoryPage()] as $page) {
            $near = $this->withSession([CustomerLocation::SESSION_KEY => '411001'])->get($page)->assertOk()->assertSeeText('Under 1 km away');
            $this->assertSame(['Deep Home Cleaning', 'Window Wash'], $this->namesIn($near->getContent()));
            $far = $this->withSession([CustomerLocation::SESSION_KEY => '110001'])->get($page)->assertOk()->assertSeeText('0 services');
            $this->assertSame([], $this->namesIn($far->getContent()));
        }
    }

    public function test_no_service_repeats_or_is_missed_between_pages(): void
    {
        // Alike in all that is sorted by.
        $urls = [$this->service->publicUrl()];
        foreach (range(1, 19) as $number) {
            $service = $this->priced('Service '.$number, '1499');
            $service->forceFill(['name' => 'Same Name'])->save();
            $urls[] = $service->publicUrl();
        }
        sort($urls);

        foreach ([[ServiceDirectory::class, [], 9], [ProviderSelection::class, self::IN_CATEGORY, 8]] as [$screen, $with, $perPage]) {
            foreach (['recommended', 'rating', 'price_asc', 'price_desc'] as $sort) {
                $page = Livewire::test($screen, $with)->set('sort', $sort)->assertSeeText('Page 1 of 3')->assertSeeText('20 services');
                $seen = [];
                foreach ([1, 2, 3] as $number) {
                    $links = $this->linksIn($page->call('gotoPage', $number)->html());
                    $this->assertCount($number < 3 ? $perPage : 20 - 2 * $perPage, $links);
                    $seen = [...$seen, ...$links];
                }
                sort($seen);
                $this->assertSame($urls, $seen, "{$screen} {$sort}");
            }
        }

        // Another filter starts at the first page again.
        Livewire::test(ServiceDirectory::class)->call('gotoPage', 3)->set('search', 'same')->assertSeeText('Page 1 of 3')->assertSeeText('19 services');
    }

    public function test_the_pager_looks_as_it_does_on_the_stores_page(): void
    {
        $stores = $this->get(route('customer.stores'))->assertOk()->getContent();
        preg_match_all('/#storeDirectory (\.page(?:r|btn|count)\b[^}]*})/', $stores, $rules);
        $this->assertCount(5, $rules[1]);

        foreach (range(1, 9) as $number) {
            $this->priced('Service '.$number, '250');
        }

        foreach (['#serviceDirectory' => $this->servicesPage(), '#providerSelection' => $this->categoryPage()] as $scope => $page) {
            $html = $this->get($page)->assertOk()->assertSee('<nav class="pager"', false)->assertSeeText('Page 1 of 2')->getContent();
            foreach ($rules[1] as $rule) {
                $this->assertStringContainsString($scope.' '.$rule, $html);
            }
            $this->assertMatchesRegularExpression('/@media\(max-width:760px\)\{\s*'.$scope.' \.pager\{justify-content:center\}/', $html);
        }
    }

    public function test_more_cards_cost_no_more_queries(): void
    {
        $this->rate($this->store, 5);
        $this->actingAs($this->customer);

        foreach ([$this->servicesPage(), $this->categoryPage()] as $page) {
            $this->queriesOf($page); // the first visit fills caches
            $few = $this->queriesOf($page);

            foreach ([$this->store, $this->anotherShop($page)] as $shop) {
                foreach (['One', 'Two'] as $name) {
                    $this->priced($name.' '.md5($page), '250', $shop);
                }
            }

            $this->assertSame($few, $this->queriesOf($page), $page);
        }
    }

    public function test_values_typed_into_the_address_are_refused(): void
    {
        $this->priced('Window Wash', '250');

        $this->get(route('customer.services', ['sort' => 'items.id;drop', 'min' => "1' or 1=1", 'q' => "' or 1=1 --"]))->assertOk()->assertSeeText('0 services');
        $this->get(route('customer.services', ['sort' => 'price;drop table items', 'cat' => ['1 or 1=1'], 'rating' => 'x']))->assertStatus(200);
        $this->assertCount(2, $this->directory([]));
    }

    private function anotherShop(string $page): Seller
    {
        $shop = $this->store->replicate();
        $shop->forceFill(['slug' => 'shop-'.md5($page), 'store_name' => 'Shop '.substr(md5($page), 0, 5)])->save();

        return $shop;
    }

    /** @return list<string> the names on the first page of /services with these set */
    private function directory(array $with): array
    {
        return $this->namesIn(Livewire::test(ServiceDirectory::class)->set($with)->assertHasNoErrors()->html());
    }

    /** @return list<string> the names on the first page of the category with these set */
    private function category(array $with): array
    {
        return $this->namesIn(Livewire::test(ProviderSelection::class, self::IN_CATEGORY)->set($with)->html());
    }

    private function queriesOf(string $page): int
    {
        $this->app->forgetScopedInstances(); // as a new request does
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get($page)->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }
}
