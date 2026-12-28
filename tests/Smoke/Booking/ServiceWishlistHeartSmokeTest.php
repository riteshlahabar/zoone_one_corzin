<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Engagement\SaveToWishlistAction;
use App\Enums\ServicePriceType;
use App\Models\Item;
use App\Models\WishlistItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Account\Livewire\LoginRegister;
use Modules\Customer\Engagement\Livewire\Wishlist;
use Modules\Customer\Service\Support\ShopPicks;
use Modules\Customer\Shell\SignIn\ContinueAfterSignIn;
use Tests\Smoke\Booking\Concerns\BooksSeveralServices;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Concerns\ReadsShareIcons;
use Tests\TestCase;

/**
 * The wishlist heart and the share icon on every service card, saving a
 * service, and its card on My Wishlist. Products are CardWishlistHeartSmokeTest.
 *
 *   php artisan test --filter=ServiceWishlistHeartSmokeTest
 */
final class ServiceWishlistHeartSmokeTest extends TestCase
{
    use BooksSeveralServices;
    use BuildsAServiceProvider;
    use ReadsShareIcons;
    use RefreshDatabase;

    private Item $similar;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildServiceProvider('service-heart');
        $this->similar = $this->addService('Window Wash', $this->serviceCategory);
        $this->addPackage($this->similar, 'Only', '300', 30, 30);
    }

    public function test_every_service_card_has_both_icons(): void
    {
        foreach ([ServicePriceType::StartingFrom, ServicePriceType::Quotation] as $priceType) {
            $this->service->forceFill(['price_type' => $priceType->value])->save();

            foreach ($this->pages() as $page) {
                $this->assertShareIcon($page, $this->service);
                $this->get($page)->assertSee($this->heartUrl(), false)->assertSee('aria-label="Save to wishlist"', false);
            }
        }
    }

    public function test_the_details_page_has_no_heart_of_its_own(): void
    {
        $this->get($this->service->publicUrl())->assertOk()->assertDontSee($this->heartUrl(), false);
    }

    public function test_a_saved_service_is_filled_everywhere_with_one_query_per_page(): void
    {
        $this->actingAs($this->customer)->postJson($this->heartUrl(), ['save' => true])
            ->assertOk()->assertJson(['saved' => true]);

        foreach ($this->pages() as $page) {
            $this->app->forgetScopedInstances(); // as a new request does
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get($page)->assertOk()->assertSee('aria-label="Remove from wishlist"', false)
                ->assertSee('aria-pressed="true"', false);

            $reads = array_filter(DB::getQueryLog(), fn (array $query): bool => str_contains($query['query'], 'from "wishlist_items"'));
            $this->assertCount(1, $reads, $page);
        }
    }

    public function test_my_wishlist_shows_a_service_as_its_cards_do(): void
    {
        $this->actingAs($this->customer);
        $this->save();
        $page = route('customer.account.wishlist');

        $this->get($page)->assertOk()->assertSee('1 SAVED ITEM')->assertSee($this->store->store_name)
            ->assertSee('From ₹1,499.00')->assertSee($this->service->publicUrl(), false)
            ->assertDontSee(route('customer.item', ['id' => $this->service->id]), false)
            ->assertSee('wire:click="addServiceAtShop('.$this->service->id.')"', false)
            ->assertSee('Book Now Deep Home Cleaning')->assertSee('Remove')->assertDontSee('UNAVAILABLE');
        $this->assertShareIcon($page, $this->service);

        $this->service->forceFill(['price_type' => ServicePriceType::Quotation->value])->save();
        $this->get($page)->assertOk()->assertSee('Request Quote')->assertDontSee('₹')->assertDontSee('addServiceAtShop', false);
    }

    public function test_the_buttons_on_my_wishlist_work(): void
    {
        $this->save();

        Livewire::actingAs($this->customer)->test(Wishlist::class)->call('addServiceAtShop', $this->service->id)
            ->assertRedirect(route('customer.store', ['id' => $this->store->id]));
        $this->assertSame([$this->service->id], array_keys(app(ShopPicks::class)->of($this->store->id)));

        Livewire::actingAs($this->customer)->test(Wishlist::class)->call('bookServiceAlone', $this->service->id)
            ->assertRedirect($this->service->publicUrl());
        Livewire::actingAs($this->customer)->test(Wishlist::class)->call('remove', $this->service->id)
            ->assertDontSee('Deep Home Cleaning')->assertSee('0 SAVED ITEMS');
    }

    public function test_one_that_cannot_be_booked_any_more_is_unavailable(): void
    {
        $this->actingAs($this->customer);
        $this->save();
        $page = route('customer.account.wishlist');
        $this->deep->forceFill(['is_in_stock' => false])->save(); // one package left

        $changes = [
            [$this->basic, ['is_in_stock' => false], ['is_in_stock' => true], 'Not available to book'],
            [$this->service, ['is_stock_blocked' => true], ['is_stock_blocked' => false], 'Withdrawn by admin'],
            [$this->service, ['is_paused' => true], ['is_paused' => false], Item::PAUSED_REASON],
            [$this->store, ['is_published' => false], ['is_published' => true], 'Not available to book'],
            [$this->store, ['status' => 'suspended'], ['status' => 'approved'], 'Store not trading'],
        ];

        foreach ($changes as [$row, $off, $on, $reason]) {
            $row->forceFill($off)->save();
            $this->get($page)->assertOk()->assertSee('Deep Home Cleaning')->assertSee('UNAVAILABLE')->assertSee($reason)
                ->assertDontSee('Out of stock')->assertDontSee('addServiceAtShop', false)->assertDontSee('Book Now')
                ->assertDontSee('href="'.$this->service->publicUrl().'"', false)->assertSee('Remove');
            $this->assertNoShareIcon($page, $this->service);
            $row->forceFill($on)->save();
        }

        $this->get($page)->assertOk()->assertDontSee('UNAVAILABLE');
    }

    public function test_only_a_service_customers_can_book_is_saved(): void
    {
        $this->actingAs($this->customer);
        $bare = $this->addService('Bare Service', $this->serviceCategory);

        // Its package, one without a package, and no item at all.
        foreach ([$this->basic->id, $bare->id, 999999] as $id) {
            $this->postJson(route('customer.wishlist.heart', ['id' => $id]), ['save' => true])->assertNotFound();
        }

        foreach ([['is_stock_blocked' => true], ['is_stock_blocked' => false, 'status' => 'draft'], ['status' => 'published', 'is_paused' => true]] as $change) {
            $this->service->forceFill($change)->save();
            $this->postJson($this->heartUrl(), ['save' => true])->assertNotFound();
        }

        $this->service->forceFill(['is_paused' => false])->save();
        $this->store->forceFill(['is_published' => false])->save();
        $this->postJson($this->heartUrl(), ['save' => true])->assertNotFound();
        $this->assertSame(0, WishlistItem::query()->count());
    }

    public function test_one_switched_off_can_still_be_removed(): void
    {
        $this->save();
        $this->service->forceFill(['is_paused' => true])->save();

        $this->actingAs($this->customer)->postJson($this->heartUrl(), ['save' => false])
            ->assertOk()->assertJson(['saved' => false]);
        $this->assertSame(0, WishlistItem::query()->count());
    }

    public function test_a_guest_signs_in_and_comes_back_with_it_saved(): void
    {
        $page = route('customer.services.category', ['category' => 'home-cleaning']);
        $this->withHeaders(['Referer' => $page])->postJson($this->heartUrl(), ['save' => true])
            ->assertStatus(401)->assertJson(['redirect' => route('customer.login')]);
        $this->assertSame(0, WishlistItem::query()->count());

        $this->signIn()->assertRedirect($page);
        $this->assertSame('Deep Home Cleaning is saved to your wishlist.', session(ContinueAfterSignIn::NOTICE)['message']);
        $this->assertSame([$this->service->id], WishlistItem::query()->where('customer_id', $this->customer->id)->pluck('item_id')->all());
    }

    public function test_one_switched_off_while_signing_in_is_not_saved(): void
    {
        $this->postJson($this->heartUrl(), ['save' => true])->assertStatus(401);
        $this->service->forceFill(['is_paused' => true])->save();

        $this->signIn();
        $this->assertSame('That item is no longer available.', session(ContinueAfterSignIn::NOTICE)['message']);
        $this->assertSame(0, WishlistItem::query()->count());
    }

    private function signIn(): Testable
    {
        return Livewire::test(LoginRegister::class)
            ->set('email', $this->customer->email)->set('password', 'password')->call('signIn');
    }

    private function save(): void
    {
        app(SaveToWishlistAction::class)->handle($this->customer, $this->service);
    }

    private function heartUrl(): string
    {
        return route('customer.wishlist.heart', ['id' => $this->service->id]);
    }

    /** @return list<string> every page with a card of the service */
    private function pages(): array
    {
        return [
            route('customer.services'),
            route('customer.services.category', ['category' => 'home-cleaning']),
            route('customer.catalog', ['category' => 'home-cleaning']),
            route('customer.search', ['q' => 'Deep']),
            route('customer.store', ['id' => $this->store->id]),
            route('customer.services.show', ['id' => $this->similar->id]),
        ];
    }
}
