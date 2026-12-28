<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Catalog\Data\VariantData;
use App\Actions\Catalog\SaveItemVariantAction;
use App\Actions\Engagement\RecordItemViewAction;
use App\Actions\Engagement\SaveToWishlistAction;
use App\Models\Item;
use App\Models\WishlistItem;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Repositories\Contracts\ServiceRepositoryContract;
use App\Repositories\Contracts\StorefrontSearchRepositoryContract;
use App\Search\SearchQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Catalog\Livewire\RelatedItems;
use Modules\Customer\Offer\Livewire\OfferDetails;
use Modules\Customer\Service\Livewire\ServiceDirectory;
use Modules\Customer\Service\Support\PickedServices;
use Modules\Customer\Service\Support\ShopPicks;
use Modules\Customer\Store\Livewire\StoreProfile;
use Modules\Seller\Catalog\Livewire\ServiceForm;
use Modules\Seller\Catalog\Livewire\ServiceList;
use Tests\Smoke\Booking\Concerns\BooksSeveralServices;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Concerns\MakesCoupons;
use Tests\TestCase;

/**
 * "Taking bookings" switched off on a service whose packages are still
 * available: customers meet it nowhere, and the shop's other services stay.
 * Placing a booking, and bookings already made: PausedServiceBookingSmokeTest.
 *
 *   php artisan test --filter=PausedServiceStorefrontSmokeTest
 */
final class PausedServiceStorefrontSmokeTest extends TestCase
{
    use BooksSeveralServices;
    use BuildsAServiceProvider;
    use MakesCoupons;
    use RefreshDatabase;

    /** The same shop's other service, taking bookings all the time. */
    private Item $open;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildServiceProvider('paused-service');
        $this->open = $this->addService('Window Wash', $this->serviceCategory);
        $this->addPackage($this->open, 'Only', '300', 30, 30);
    }

    public function test_it_leaves_every_list_and_comes_back(): void
    {
        foreach ([false, true] as $signedIn) {
            foreach ([true, false, true] as $taking) {
                $this->takingBookings($taking);
                $signedIn ? $this->actingAs($this->customer) : auth()->logout();

                foreach ($this->listPages() as $page) {
                    $shown = $this->get($page)->assertOk()->assertSee('Window Wash');
                    $taking ? $shown->assertSee('Deep Home Cleaning') : $shown->assertDontSee('Deep Home Cleaning');
                }
            }
        }
    }

    public function test_its_own_page_and_the_booking_steps_are_not_found(): void
    {
        $this->actingAs($this->customer);
        $pages = array_map(fn (string $name): string => route($name, ['id' => $this->service->id]), [
            'customer.services.show', 'customer.book', 'customer.book.time', 'customer.book.review',
        ]);
        $this->takingBookings(false);
        $this->actingAs($this->customer);

        foreach ($pages as $page) {
            $this->get($page)->assertNotFound();
        }
        $this->followingRedirects()->get(route('customer.item', ['id' => $this->service->id]))->assertNotFound();

        $this->takingBookings(true);
        $this->actingAs($this->customer)->get($pages[0])->assertOk()->assertSee('Basic')->assertSee('Premium');
        $this->get($pages[1])->assertOk();
    }

    public function test_a_shop_with_nothing_open_leaves_the_services_pages_only(): void
    {
        $this->takingBookings(false, $this->open);
        $this->takingBookings(false);

        foreach ([route('customer.services'), $this->categoryPage()] as $page) {
            $this->get($page)->assertOk()->assertDontSee('Smoke Kitchen');
        }
        $this->get($this->shopPage())->assertOk()->assertSee('Smoke Kitchen')->assertDontSee('Book Now');

        $this->takingBookings(true);
        $this->get(route('customer.services'))->assertOk()->assertSee('Smoke Kitchen')->assertSee('From ₹1,499.00');
    }

    /** The search finds a shop by what it sells: not by what it does not take bookings for. */
    public function test_the_shop_is_not_found_by_a_paused_service(): void
    {
        $shops = fn (string $text): int => app(StorefrontSearchRepositoryContract::class)
            ->search(StorefrontSearchRepositoryContract::STORES, SearchQuery::fromText($text), null, 10, 1)->rows->total();
        $this->assertSame([1, 1], [$shops('deep'), $shops('window')]);

        $this->takingBookings(false);
        $this->assertSame([0, 1], [$shops('deep'), $shops('window')]);

        $this->takingBookings(true);
        $this->assertSame(1, $shops('deep'));
    }

    public function test_the_shop_page_counts_and_offers_only_open_services(): void
    {
        $items = app(ItemRepositoryContract::class);
        $page = Livewire::test(StoreProfile::class, ['id' => $this->store->id])->call('addService', $this->service->id)->call('addService', $this->open->id)
            ->assertSeeText('2 services');
        $this->assertSame(2, $items->sellableCountForSeller((int) $this->store->id));
        $this->takingBookings(false);

        // Added before it was switched off: taken out with a message.
        $page->call('bookAdded')->assertNoRedirect()
            ->assertSeeText('“Deep Home Cleaning” was removed. It can no longer be booked.')->assertSeeText('1 service');
        $this->assertSame([$this->open->id], array_keys(app(ShopPicks::class)->of($this->store->id)));
        $this->assertSame(1, $items->sellableCountForSeller((int) $this->store->id));

        // Pressed on a page opened before.
        Livewire::test(StoreProfile::class, ['id' => $this->store->id])
            ->call('bookOnly', $this->service->id)->assertNoRedirect()->assertDispatched('cart-notify', message: PickedServices::GONE)
            ->call('addService', $this->service->id)->assertSeeText('1 service')->assertSeeText(PickedServices::GONE)
            ->call('bookAdded')->assertRedirect();
    }

    public function test_the_buttons_of_other_pages_refuse_it(): void
    {
        $this->takingBookings(false);

        foreach (['addServiceAtShop', 'bookServiceAlone'] as $button) {
            Livewire::test(ServiceDirectory::class)->call($button, $this->service->id)
                ->assertNoRedirect()->assertDispatched('cart-notify', message: PickedServices::GONE);
        }

        $this->assertSame([], app(ShopPicks::class)->of($this->store->id));
        $this->assertSame([$this->open->id], app(ServiceRepositoryContract::class)->bookableAmong([$this->service->id, $this->open->id]));
    }

    public function test_a_saved_or_seen_one_is_shown_as_unavailable(): void
    {
        app(SaveToWishlistAction::class)->handle($this->customer, $this->service);
        app(RecordItemViewAction::class)->handle($this->customer, $this->service);
        $this->takingBookings(false);
        $this->actingAs($this->customer);

        foreach (['customer.account.wishlist', 'customer.account.recently-viewed'] as $page) {
            $this->get(route($page))->assertOk()->assertSee('Deep Home Cleaning')
                ->assertDontSee('addServiceAtShop', false)->assertDontSee('Book Now')
                ->assertDontSee('href="'.$this->service->publicUrl().'"', false);
        }
        $this->get(route('customer.account.wishlist'))->assertSee('UNAVAILABLE')->assertSee('Not available to book')->assertDontSee('Out of stock');

        // It can be taken off the wishlist, not saved again until it is back.
        $heart = route('customer.wishlist.heart', ['id' => $this->service->id]);
        $this->postJson($heart, ['save' => false])->assertOk();
        $this->postJson($heart, ['save' => true])->assertNotFound();
        $this->takingBookings(true);
        $this->actingAs($this->customer)->postJson($heart, ['save' => true])->assertOk();
        $this->assertSame(1, WishlistItem::query()->count());
        $this->get(route('customer.account.wishlist'))->assertDontSee('UNAVAILABLE')->assertSee('Book Now');
    }

    public function test_an_offer_lists_and_books_open_services_only(): void
    {
        $offer = $this->makeCoupon(['code' => 'CLEAN20', 'applies_to' => 'services']);
        $this->takingBookings(false);

        $this->get(route('customer.offer', $offer->id))->assertOk()->assertSeeText('Window Wash')->assertDontSeeText('Deep Home Cleaning');
        Livewire::test(OfferDetails::class, ['id' => $offer->id])->call('bookService', $this->service->id)->assertNotFound();
        Livewire::test(OfferDetails::class, ['id' => $offer->id])->call('bookService', $this->open->id)->assertRedirect();
    }

    /** The other switch, on one package: that package is gone, the service stays. */
    public function test_one_package_switched_off_works_as_before(): void
    {
        $this->basic->forceFill(['is_in_stock' => false])->save();

        foreach ($this->listPages() as $page) {
            $this->get($page)->assertOk()->assertSee('Deep Home Cleaning');
        }
        $this->get($this->service->publicUrl())->assertOk()->assertSee('Premium')->assertDontSee('Basic');
        $services = app(ServiceRepositoryContract::class);
        $this->assertNull($services->findBookablePackage($this->service->id, $this->basic->id));
        $this->assertNotNull($services->findBookablePackage($this->service->id, $this->deep->id));
    }

    /** The rule is for services: a product marked out of stock still sells through a size in stock. */
    public function test_a_product_with_a_size_in_stock_stays_listed(): void
    {
        $mop = $this->product();
        app(SaveItemVariantAction::class)->handle($mop, VariantData::fromArray(['label' => 'Large', 'price_rupees' => '120', 'stock_qty' => 9, 'is_in_stock' => true]))
            ->forceFill(['status' => 'published'])->save();
        $mop->forceFill(['is_in_stock' => false])->save();

        foreach ([$this->shopPage(), $this->listing()] as $page) {
            $this->get($page)->assertOk()->assertSee('Steel Mop');
        }
        $this->assertSame(3, app(ItemRepositoryContract::class)->sellableCountForSeller((int) $this->store->id));
    }

    public function test_the_strips_under_a_product_leave_it_out(): void
    {
        $mop = $this->product();
        Livewire::test(RelatedItems::class, ['item' => $mop])->assertSee('Deep Home Cleaning')->assertSee('Window Wash');
        $this->takingBookings(false);
        Livewire::test(RelatedItems::class, ['item' => $mop])->assertDontSee('Deep Home Cleaning')->assertSee('Window Wash');
    }

    /** Off through the service form, as its "Taking bookings" box; on again from the services list. */
    private function takingBookings(bool $taking, ?Item $service = null): void
    {
        $service ??= $this->service;

        if ($service->refresh()->is_in_stock !== $taking) {
            $taking
                ? Livewire::actingAs($this->owner)->test(ServiceList::class)->call('rowAction', 'stock', $service->id)
                : Livewire::actingAs($this->owner)->test(ServiceForm::class, ['id' => $service->id])
                    ->set('form.duration_min_minutes', '30')->set('form.duration_max_minutes', '60')
                    ->set('form.is_in_stock', false)->call('submit')->assertHasNoErrors();
        }

        $this->assertSame($taking, $service->refresh()->is_in_stock);
        $this->assertTrue($service->packages()->where('is_in_stock', true)->exists(), 'Its packages keep their own switch.');
        auth()->logout();
    }

    private function product(): Item
    {
        $mop = $this->addService('Steel Mop', $this->serviceCategory);
        $mop->forceFill(['kind' => 'product'])->save();

        return $mop;
    }

    /** @return list<string> */
    private function listPages(): array
    {
        return [
            route('customer.services'),
            $this->categoryPage(),
            $this->listing(),
            route('customer.search', ['q' => 'cleaning']),
            $this->shopPage(),
            // "Similar services" of the open one.
            $this->open->publicUrl(),
        ];
    }

    private function shopPage(): string
    {
        return route('customer.store', ['id' => $this->store->id]);
    }

    private function categoryPage(): string
    {
        return route('customer.services.category', ['category' => 'home-cleaning']);
    }

    private function listing(): string
    {
        return route('customer.catalog', ['category' => 'home-cleaning']);
    }
}
