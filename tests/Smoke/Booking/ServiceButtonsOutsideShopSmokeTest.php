<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Enums\ServicePriceType;
use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\Customer\Catalog\Livewire\ItemListing;
use Modules\Customer\Search\Livewire\SearchResults;
use Modules\Customer\Service\Livewire\ProviderSelection;
use Modules\Customer\Service\Livewire\ServiceDetail;
use Modules\Customer\Service\Livewire\ServiceDirectory;
use Modules\Customer\Service\Support\PickedServices;
use Modules\Customer\Service\Support\ShopPicks;
use Modules\Customer\Store\Livewire\StoreProfile;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Smoke\Booking\Concerns\BooksSeveralServices;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\TestCase;

/**
 * Add and Book Now of a service on every page but its shop's own: /services,
 * /services/category/{category}, "Similar services", /c/{category}, /search.
 *
 *   php artisan test --filter=ServiceButtonsOutsideShopSmokeTest
 */
final class ServiceButtonsOutsideShopSmokeTest extends TestCase
{
    use BooksSeveralServices;
    use BuildsAServiceProvider;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildServiceProvider('outside');
    }

    /** @return array<string, array{class-string, array<string, mixed>}> */
    public static function screens(): array
    {
        return [
            '/services' => [ServiceDirectory::class, []],
            '/services/category' => [ProviderSelection::class, ['category' => 'home-cleaning']],
            '/c' => [ItemListing::class, ['category' => 'home-cleaning']],
            '/search' => [SearchResults::class, []],
        ];
    }

    public function test_every_page_shows_both_buttons_to_guests_and_customers(): void
    {
        $similar = $this->window();

        foreach ([false, true] as $signedIn) {
            if ($signedIn) {
                $this->actingAs($this->customer);
            }

            foreach ($this->pages($similar) as $page) {
                $this->get($page)->assertOk()
                    ->assertSee('wire:click="addServiceAtShop('.$this->service->id.')"', false)
                    ->assertSee('$wire.bookServiceAlone('.$this->service->id.')', false)
                    ->assertSee('aria-label="Book Now Deep Home Cleaning"', false);
            }
        }
    }

    public function test_a_card_shows_three_services_at_most_with_their_prices(): void
    {
        foreach (['Bathroom', 'Carpet', 'Zebra blinds'] as $name) {
            $this->addPackage($this->addService($name, $this->serviceCategory), 'Only', '250', 30, 30);
        }

        foreach ([route('customer.services'), $this->categoryPage()] as $page) {
            $this->assertSame(3, substr_count($this->get($page)->assertOk()->getContent(), 'class="svcrow"'));
            $this->get($page)->assertSeeInOrder(['Bathroom', 'From ₹100.00', 'Carpet', 'Deep Home Cleaning', 'From ₹1,499.00'])
                ->assertDontSee('Zebra blinds');
        }

        // The other link of each card is there as before; all of them are on the shop's page.
        $this->get(route('customer.services'))->assertSee('View services')->assertSee(route('customer.store', ['id' => $this->store->id]), false);
        $this->get($this->categoryPage())->assertSee('Select provider');
    }

    public function test_the_category_page_lists_services_of_that_category_only(): void
    {
        $this->buildSofaCleaning();

        $this->get($this->categoryPage())->assertOk()->assertSee('Deep Home Cleaning')->assertDontSee('Sofa Cleaning');
        $this->get(route('customer.services'))->assertOk()->assertSee('Deep Home Cleaning')->assertSee('Sofa Cleaning');
    }

    #[DataProvider('screens')]
    public function test_add_opens_the_shops_page_with_the_service_added(string $screen, array $with): void
    {
        Livewire::test($screen, $with)->call('addServiceAtShop', $this->service->id)
            ->assertRedirect(route('customer.store', ['id' => $this->store->id]));

        $this->assertSame([$this->service->id], array_keys(app(ShopPicks::class)->of($this->store->id)));
        $this->get(route('customer.store', ['id' => $this->store->id]))->assertOk()
            ->assertSee('1 service')->assertSee('From ₹1,499.00');
    }

    public function test_services_added_on_different_pages_join_one_list_per_shop(): void
    {
        $similar = $this->window();
        $rival = $this->rivalService();

        Livewire::test(ServiceDirectory::class)->call('addServiceAtShop', $this->service->id);
        Livewire::test(ServiceDetail::class, ['id' => $this->service->id])->call('addServiceAtShop', $similar->id);
        // Twice is once, and another shop's service goes to that shop's own list.
        Livewire::test(SearchResults::class)->call('addServiceAtShop', $similar->id)->call('addServiceAtShop', $rival->id)
            ->assertRedirect(route('customer.store', ['id' => $rival->seller_id]));

        $this->assertSame([$this->service->id, $similar->id], array_keys(app(ShopPicks::class)->of($this->store->id)));
        $this->assertSame([$rival->id], array_keys(app(ShopPicks::class)->of((int) $rival->seller_id)));
    }

    #[DataProvider('screens')]
    public function test_book_now_books_this_one_only_and_leaves_the_list(string $screen, array $with): void
    {
        $similar = $this->window();
        app(PickedServices::class)->addAtItsShop($similar->id);

        Livewire::test($screen, $with)->call('bookServiceAlone', $this->service->id)
            ->assertRedirect(route('customer.services.show', ['id' => $this->service->id]));

        $this->assertSame([$similar->id], array_keys(app(ShopPicks::class)->of($this->store->id)));
        $this->get(route('customer.services.show', ['id' => $this->service->id]))->assertOk()->assertSee('Deep Home Cleaning');
    }

    public function test_one_that_cannot_join_is_refused_on_the_shops_page_once(): void
    {
        $home = $this->window();
        $home->forceFill(['serves_at_provider' => false])->save();
        $shopOnly = $this->window('Rug Wash');
        $shopOnly->forceFill(['serves_at_customer' => false])->save();

        Livewire::test(ServiceDirectory::class)->call('addServiceAtShop', $home->id);
        Livewire::test(ServiceDirectory::class)->call('addServiceAtShop', $shopOnly->id)
            ->assertRedirect(route('customer.store', ['id' => $this->store->id]));

        $this->assertSame([$home->id], array_keys(app(ShopPicks::class)->of($this->store->id)));
        $page = route('customer.store', ['id' => $this->store->id]);
        $this->get($page)->assertOk()->assertSee('“Rug Wash” cannot be added.');
        $this->get($page)->assertOk()->assertDontSee('cannot be added.');
    }

    public function test_a_service_on_quotation_has_request_quote_only(): void
    {
        $similar = $this->window();
        $this->service->forceFill(['price_type' => ServicePriceType::Quotation->value])->save();

        foreach ($this->pages($similar) as $page) {
            $this->get($page)->assertOk()->assertSee('Request Quote')
                ->assertDontSee('addServiceAtShop('.$this->service->id.')', false)
                ->assertDontSee('bookServiceAlone('.$this->service->id.')', false);
        }

        // Posted all the same: the shop's page refuses it.
        Livewire::test(ServiceDirectory::class)->call('addServiceAtShop', $this->service->id);
        $this->assertSame([], app(ShopPicks::class)->of($this->store->id));
    }

    public function test_a_service_no_booking_can_start_has_no_button(): void
    {
        $bare = $this->addService('Bare Service', $this->serviceCategory);

        foreach ([$this->listing(), route('customer.search', ['q' => 'Service'])] as $page) {
            $this->get($page)->assertOk()->assertDontSee('ServiceAtShop('.$bare->id.')', false)
                ->assertDontSee('bookServiceAlone('.$bare->id.')', false)->assertDontSee('Book Now Bare Service');
        }
    }

    public function test_ids_that_cannot_be_booked_are_refused(): void
    {
        $off = $this->window('Switched off');
        $off->forceFill(['is_paused' => true])->save();
        $draft = $this->window('Still a draft');
        $draft->forceFill(['status' => 'draft'])->save();

        foreach ([$off->id, $draft->id, $this->basic->id, 999999] as $id) {
            foreach (['addServiceAtShop', 'bookServiceAlone'] as $button) {
                Livewire::test(ServiceDirectory::class)->call($button, $id)
                    ->assertNoRedirect()->assertDispatched('cart-notify', message: PickedServices::GONE);
            }
        }

        $this->store->forceFill(['is_published' => false])->save();
        Livewire::test(ServiceDirectory::class)->call('addServiceAtShop', $this->service->id)->assertNoRedirect();
        $this->assertSame([], app(ShopPicks::class)->of($this->store->id));
    }

    public function test_opening_a_page_adds_nothing(): void
    {
        foreach ([...$this->pages($this->window()), route('customer.services', ['addServiceAtShop' => $this->service->id])] as $page) {
            $this->get($page)->assertOk();
        }

        $this->assertSame([], app(ShopPicks::class)->of($this->store->id));
        $this->get(route('customer.store', ['id' => $this->store->id, 'add' => $this->service->id]))->assertOk();
        $this->assertSame([], app(ShopPicks::class)->of($this->store->id));
    }

    public function test_more_services_cost_no_more_queries(): void
    {
        foreach ([route('customer.services'), $this->categoryPage(), $this->listing()] as $page) {
            $this->queriesOf($page); // the first visit fills caches
            $before = $this->queriesOf($page);

            foreach (['One', 'Two', 'Three'] as $name) {
                $this->window($name.' '.substr(md5($page), 0, 5));
            }

            $this->assertSame($before, $this->queriesOf($page), $page);
        }
    }

    public function test_a_hostile_name_stays_text(): void
    {
        $hostile = 'Deep"><script>alert(1)</script>';
        $this->service->forceFill(['name' => $hostile])->save();

        foreach ($this->pages($this->window()) as $page) {
            $this->get($page)->assertOk()->assertDontSee($hostile, false);
        }
    }

    public function test_the_shop_page_keeps_its_own_buttons(): void
    {
        $this->get(route('customer.store', ['id' => $this->store->id]))->assertOk()->assertDontSee('addServiceAtShop', false);
        Livewire::test(StoreProfile::class, ['id' => $this->store->id])->call('addService', $this->service->id)->assertNoRedirect();
        $this->assertSame([$this->service->id], array_keys(app(ShopPicks::class)->of($this->store->id)));
    }

    private function window(string $name = 'Window Wash'): Item
    {
        $service = $this->addService($name, $this->serviceCategory);
        $this->addPackage($service, 'Only', '300', 30, 30);

        return $service;
    }

    private function queriesOf(string $page): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get($page)->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }

    private function categoryPage(): string
    {
        return route('customer.services.category', ['category' => 'home-cleaning']);
    }

    private function listing(): string
    {
        return route('customer.catalog', ['category' => 'home-cleaning']);
    }

    /** @return list<string> every page with a card of the first service, but its shop's */
    private function pages(Item $similar): array
    {
        return [
            route('customer.services'),
            $this->categoryPage(),
            $this->listing(),
            route('customer.search', ['q' => mb_substr($this->service->name, 0, 4)]),
            route('customer.services.show', ['id' => $similar->id]),
        ];
    }
}
