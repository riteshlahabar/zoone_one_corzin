<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Booking\ServiceBundler;
use App\Enums\ItemStatus;
use App\Enums\ServicePriceType;
use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Search\Livewire\SearchResults;
use Modules\Customer\Service\Support\PickedServices;
use Modules\Customer\Service\Support\ShopPicks;
use Modules\Customer\Store\Livewire\StoreProfile;
use Tests\Smoke\Booking\Concerns\BooksSeveralServices;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\TestCase;

/**
 * Add on the service cards of `/stores/{id}` and the bar that shows what was
 * added. Booking them is BookAddedServicesSmokeTest.
 *
 *   php artisan test --filter=AddServicesOnShopPageSmokeTest
 */
final class AddServicesOnShopPageSmokeTest extends TestCase
{
    use BooksSeveralServices;
    use BuildsAServiceProvider;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildServiceProvider('shop-add');
        $this->buildSofaCleaning();
    }

    public function test_services_are_added_and_taken_out_again(): void
    {
        $wash = $this->fixed('Window Wash', '50', 30);
        $trim = $this->fixed('Garden Trim', '300', 45);

        $page = $this->shop()->assertSee('Book Now')->assertDontSeeHtml('class="addedbar"');
        $this->assertCard($page, $wash, added: false);

        $page->call('addService', $wash->id)->assertSeeText('1 service')->assertSeeText('30 min')->assertDontSeeText('From ₹50.00');
        $page->call('addService', $trim->id)->assertSeeText('2 services')->assertSeeText('75 min')->assertSeeText('₹350.00');
        $this->assertCard($page, $wash, added: true);
        $this->assertCard($page, $trim, added: true);
        $this->assertCard($page, $this->sofa, added: false);

        // The second half of a double tap: still added, still two.
        $page->call('addService', $trim->id)->assertSeeText('2 services');

        // Several packages: the cheapest one, and it says From.
        $page->call('addService', $this->sofa->id)->assertSeeText('3 services')->assertSeeText('1 hr 45 min – 2 hr')->assertSeeText('From ₹650.00');

        $page->call('dropService', $this->sofa->id)->call('dropService', $wash->id)->assertSeeText('1 service')->assertDontSeeText('services ·');
        $this->assertCard($page, $wash, added: false);
        $page->call('dropService', $trim->id)->call('dropService', $trim->id)->assertDontSeeHtml('class="addedbar"');
    }

    public function test_the_added_services_stay_while_the_customer_looks_around(): void
    {
        foreach (range(1, 9) as $n) {
            $this->fixed("A{$n} Service", '10', 15);
        }

        $page = $this->shop()->call('addService', $this->sofa->id)->call('setPage', 2);
        $this->assertCard($page, $this->sofa, added: true);
        $page->call('setPage', 1)->assertDontSee('Sofa Cleaning')->assertSeeHtml('class="addedbar"')
            ->call('showTab', 'about')->assertSeeHtml('class="addedbar"')->assertSeeText('From ₹300.00');

        // A reload, and the page after signing in.
        $this->get($this->address())->assertOk()->assertSee('class="addedbar"', false);
        $this->actingAs($this->customer)->get($this->address())->assertSee('class="addedbar"', false);
    }

    public function test_each_shop_has_its_own_list(): void
    {
        $rival = $this->rivalService();
        $this->shop()->call('addService', $this->sofa->id);

        $other = $this->shop((int) $rival->seller_id)->assertDontSeeHtml('class="addedbar"')->call('addService', $rival->id)
            ->assertSeeText('1 service')->assertSeeText('₹1.00');
        $this->shop()->assertSeeText('From ₹300.00');

        $other->call('dropService', $rival->id)->call('dropService', $this->sofa->id);
        $this->assertSame([$this->sofa->id => 'Sofa Cleaning'], $this->picks());
    }

    public function test_a_service_on_quotation_has_no_add(): void
    {
        $this->sofa->forceFill(['price_type' => ServicePriceType::Quotation->value])->save();

        $page = $this->shop()->assertSee('Request Quote')->assertDontSeeHtml("svcbtns-{$this->sofa->id}")
            ->call('addService', $this->sofa->id)
            ->assertDispatched('cart-notify', message: '“Sofa Cleaning” cannot be added. '.ServiceBundler::QUOTATION_ALONE);
        $this->assertSame([], $this->picks());

        $page->call('addService', $this->service->id)->call('addService', $this->sofa->id)
            ->assertSeeText('1 service')->assertSeeText('“Sofa Cleaning” cannot be added.');
    }

    public function test_services_without_a_common_place_are_refused_and_told_why(): void
    {
        $home = $this->fixed('Home Visit', '100', 30, customer: true);
        $salon = $this->fixed('Salon Cut', '200', 30, provider: true);
        $video = $this->fixed('Video Talk', '300', 30, online: true);

        $page = $this->shop()->call('addService', $home->id)->call('addService', $salon->id)
            ->assertSeeText('“Salon Cut” cannot be added. This service is not done at your location. '.ServiceBundler::ONE_PLACE)
            ->assertSeeText('1 service');
        $this->assertCard($page, $salon, added: false);
        // Said once.
        $page->call('$refresh')->assertDontSeeText('cannot be added');

        // Each two of these have a place in common, all three have none.
        $both = $this->fixed('Home Or Salon', '100', 30, customer: true, provider: true);
        $video->forceFill(['serves_at_customer' => true])->save();
        $mixed = $this->fixed('Salon Or Video', '100', 30, provider: true, online: true);
        $page->call('dropService', $home->id)->call('addService', $both->id)->call('addService', $video->id)->assertSeeText('2 services')
            ->call('addService', $mixed->id)->assertSeeText('“Salon Or Video” cannot be added.')->assertSeeText('2 services');
    }

    public function test_an_eleventh_service_is_refused(): void
    {
        $page = $this->shop();
        $ids = array_map(fn (int $n): int => $this->fixed("Job {$n}", '10', 15)->id, range(1, 11));

        foreach ($ids as $id) {
            $page->call('addService', $id);
        }

        $page->assertSeeText('10 services')->assertSeeText('2 hr 30 min')->assertSeeText('“Job 11” cannot be added. '.ServiceBundler::tooMany());
        $this->assertSame(array_slice($ids, 0, 10), array_keys($this->picks()));
    }

    public function test_a_service_switched_off_leaves_the_list_with_a_message(): void
    {
        $page = $this->shop()->call('addService', $this->service->id)->call('addService', $this->sofa->id);
        $this->sofa->forceFill(['status' => ItemStatus::Draft->value])->save();

        // Before booking, the customer sees what is left.
        $page->call('bookAdded')->assertNoRedirect()->assertSeeText('“Sofa Cleaning” was removed. It can no longer be booked.')->assertSeeText('1 service');
        $this->assertSame([$this->service->id => 'Deep Home Cleaning'], $this->picks());

        // The last one gone: no bar, so the toast says it.
        $this->service->packages()->update(['is_in_stock' => false]);
        $this->shop()->assertDontSeeHtml('class="addedbar"')
            ->assertDispatched('cart-notify', message: '“Deep Home Cleaning” was removed. It can no longer be booked.')
            ->call('bookAdded')->assertDispatched('cart-notify', message: 'Please add a service first.')->assertNoRedirect();
    }

    public function test_ids_that_are_not_this_shops_services_are_refused(): void
    {
        $rival = $this->rivalService();
        $draft = $this->fixed('Secret Draft', '10', 15);
        $draft->forceFill(['status' => ItemStatus::Draft->value])->save();
        $product = $this->fixed('Mop', '10', 15);
        $product->forceFill(['kind' => 'product'])->save();
        $page = $this->shop();

        foreach ([$rival->id, $draft->id, $product->id, $this->small->id, 999999, 0, -1] as $id) {
            $page->call('addService', $id)->assertDispatched('cart-notify', message: PickedServices::GONE)
                ->assertDontSeeHtml('class="addedbar"')->assertDontSee('Secret Draft')->assertDontSee('Rival Cleaning')
                ->call('bookOnly', $id)->assertNoRedirect()->assertDispatched('cart-notify', message: PickedServices::GONE);
        }
        $this->assertSame([], $this->picks());
    }

    public function test_a_guests_list_ends_after_45_quiet_minutes(): void
    {
        $page = $this->shop()->call('addService', $this->sofa->id);

        // Every look at the shop page keeps it a while longer.
        $this->travel(40)->minutes();
        $page->call('$refresh')->assertSeeHtml('class="addedbar"');
        $this->travel(40)->minutes();
        $page->call('$refresh')->assertSeeHtml('class="addedbar"');

        $this->travel(46)->minutes();
        $page->call('bookAdded')->assertNoRedirect()->assertDontSeeHtml('class="addedbar"')->assertDispatched('cart-notify', message: PickedServices::EXPIRED);
        $page->call('$refresh')->assertNotDispatched('cart-notify');
    }

    public function test_a_customers_list_stays_until_it_is_booked_or_removed(): void
    {
        $this->shop()->call('addService', $this->sofa->id);
        $this->actingAs($this->customer);
        $page = $this->shop()->call('addService', $this->service->id)->assertSeeText('2 services');

        $this->travel(3)->days();
        $page->call('$refresh')->assertSeeText('2 services')->assertNotDispatched('cart-notify');

        // Signing out ends the session, not the list.
        $this->post(route('customer.logout'));
        $this->shop()->assertDontSeeHtml('class="addedbar"');
        $this->actingAs($this->customer);
        $this->shop()->assertSeeText('2 services')->call('dropService', $this->sofa->id)->assertSeeText('1 service');
    }

    public function test_the_list_costs_one_lookup_and_none_when_empty(): void
    {
        $items = fn (): int => $this->itemReads(fn () => $this->shop());
        $empty = $items();

        $page = $this->shop()->call('addService', $this->sofa->id);
        $one = $items();
        foreach (range(1, 4) as $n) {
            $page->call('addService', $this->fixed("Extra {$n}", '10', 15)->id);
        }

        // The services, and their packages.
        $this->assertSame($empty + 2, $one);
        $this->assertSame($one, $items());
        // Adding reads the same once.
        $this->assertSame($one, $this->itemReads(fn () => $page->call('addService', $this->service->id)));
    }

    public function test_names_are_escaped_and_other_pages_keep_their_card(): void
    {
        $this->sofa->forceFill(['name' => 'Sofa "><script>alert(1)</script>'])->save();
        $this->fixed('Home Visit', '100', 30, customer: true);
        $page = $this->shop()->call('addService', $this->sofa->id)->assertDontSeeHtml('<script>alert(1)</script>');
        $this->sofa->forceFill(['status' => ItemStatus::Draft->value])->save();
        $page->call('addService', $this->service->id)->assertSeeText('was removed.')->assertDontSeeHtml('<script>alert(1)</script>');

        Livewire::withQueryParams(['q' => 'home visit'])->test(SearchResults::class)->assertSee('Home Visit')->assertSee('Book Now')
            ->assertDontSeeHtml('svcadd')->assertDontSeeHtml('class="addedbar"');
    }

    /** A service with one package at a fixed price, done at the given places, or at both of the usual ones. */
    private function fixed(string $name, string $rupees, int $minutes, bool $customer = false, bool $provider = false, bool $online = false): Item
    {
        $any = $customer || $provider || $online;
        $service = $this->addService($name, $this->upholstery);
        $service->forceFill([
            'price_type' => ServicePriceType::Fixed->value, 'serves_online' => $online,
            'serves_at_customer' => $customer || ! $any, 'serves_at_provider' => $provider || ! $any,
        ])->save();
        $this->addPackage($service, 'Only', $rupees, $minutes, $minutes);

        return $service;
    }

    private function shop(?int $storeId = null): Testable
    {
        return Livewire::test(StoreProfile::class, ['id' => $storeId ?? $this->store->id]);
    }

    private function address(): string
    {
        return route('customer.store', ['id' => $this->store->id]);
    }

    /** @return array<int, string> */
    private function picks(): array
    {
        return app(ShopPicks::class)->of((int) $this->store->id);
    }

    private function assertCard(Testable $page, Item $service, bool $added): void
    {
        $page->assertSeeHtml('aria-pressed="'.($added ? 'true' : 'false').'" aria-label="'.($added ? 'Added ' : 'Add ').e($service->name).'"');
    }

    private function itemReads(callable $visit): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $visit();
        DB::disableQueryLog();

        return collect(DB::getQueryLog())->filter(fn (array $q): bool => str_starts_with($q['query'], 'select * from "items"'))->count();
    }
}
