<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Booking\Data\ServicePackageData;
use App\Actions\Booking\SaveServicePackageAction;
use App\Actions\Catalog\Data\VariantData;
use App\Actions\Catalog\SaveItemVariantAction;
use App\Enums\BusinessType;
use App\Enums\ItemKind;
use App\Enums\UserRole;
use App\Models\CartLine;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Account\Livewire\LoginRegister;
use Modules\Customer\Catalog\Livewire\ItemListing;
use Modules\Customer\Home\Livewire\PopularProducts;
use Modules\Customer\Search\Livewire\SearchResults;
use Modules\Customer\Shell\Livewire\CartLink;
use Modules\Customer\Shell\SignIn\PendingPurchase;
use Modules\Customer\Store\Livewire\StoreProfile;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * Add, − and + on the product cards of the home page, /c/{category}, /search
 * and /stores/{id}. Buy Now beside them is CardBuyNowSmokeTest.
 *
 *   php artisan test --filter=CardAddButtonSmokeTest
 */
final class CardAddButtonSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('cards');
        $this->item = $this->makePublishedItem('Copper Kettle', '249');
    }

    /** @return array<string, array{0: string}> */
    public static function screens(): array
    {
        return ['home' => ['home'], ...self::screensWithServices()];
    }

    /** @return array<string, array{0: string}> the home page's strip has products and food only */
    public static function screensWithServices(): array
    {
        return ['category' => ['category'], 'search' => ['search'], 'store' => ['store']];
    }

    #[DataProvider('screens')]
    public function test_add_becomes_a_stepper_and_the_last_minus_brings_add_back(string $screen): void
    {
        $page = $this->screen($screen)
            ->assertSeeHtml('aria-label="Add Copper Kettle to cart"')
            ->assertDontSee('View details');

        $page->call('addToCart', $this->item->id)
            ->assertDispatchedTo(CartLink::class, 'cart-changed')
            ->assertDispatched('cart-notify', message: 'Copper Kettle is in your basket.');
        $this->assertStepper($page, 1);

        // The tap's time comes along and changes nothing.
        $page->call('addToCart', $this->item->id, 1234.5)->assertNotDispatched('cart-changed');
        $this->assertStepper($page, 2);

        $page->call('takeOneOut', $this->item->id, 1300.5)->assertNotDispatched('cart-changed');
        $this->assertStepper($page, 1);

        $page->call('takeOneOut', $this->item->id)
            ->assertDispatchedTo(CartLink::class, 'cart-changed')
            ->assertSeeHtml('aria-label="Add Copper Kettle to cart"')
            ->assertDontSeeHtml('class="cardstep"');
        $this->assertSame(0, CartLine::query()->count());

        // One tap too many finds nothing left to take.
        $page->call('takeOneOut', $this->item->id)->assertOk();
        $this->assertSame(0, CartLine::query()->count());
    }

    #[DataProvider('screens')]
    public function test_a_page_opens_with_the_quantities_in_the_cart(string $screen): void
    {
        $this->addToBasket($this->item, 7);

        $this->assertStepper($this->screen($screen), 7);
        $this->actingAs($this->customer)->get($this->address($screen))->assertOk()
            ->assertSee('<span class="cardcount" aria-live="polite">7</span>', false)
            ->assertSee(route('customer.item', ['id' => $this->item->id]), false);

        // Changed on another page: the recount Back asks for shows it.
        $page = $this->screen($screen);
        CartLine::query()->sole()->update(['quantity' => 3]);
        $this->assertStepper($page->dispatch('cart-changed'), 3);
    }

    #[DataProvider('screens')]
    public function test_the_quantities_cost_one_query_however_many_cards(string $screen): void
    {
        foreach (range(1, 3) as $n) {
            $this->addToBasket($this->makePublishedItem("Kettle {$n}"), $n);
        }

        $this->actingAs($this->customer);
        DB::enableQueryLog();
        $page = $this->screen($screen);
        $reads = collect(DB::getQueryLog())->filter(fn (array $q): bool => str_contains($q['query'], 'from "cart_lines"')
            && str_contains($q['query'], 'item_id') && ! str_contains($q['query'], 'count('));
        DB::disableQueryLog();

        $this->assertCount(1, $reads);
        $this->assertSame(3, substr_count($page->html(), 'class="cardstep"'));
    }

    #[DataProvider('screens')]
    public function test_plus_stops_at_the_stock_and_at_the_sellers_limit_and_says_so(string $screen): void
    {
        $this->item->forceFill(['stock_qty' => 2])->save();
        $page = $this->screen($screen)->call('addToCart', $this->item->id)->call('addToCart', $this->item->id);

        $page->call('addToCart', $this->item->id)
            ->assertDispatched('cart-notify', message: 'Only 2 of Copper Kettle left.');
        $this->assertStepper($page, 2);

        $this->item->forceFill(['stock_qty' => null, 'max_per_order' => 2])->save();
        $page->call('addToCart', $this->item->id)
            ->assertDispatched('cart-notify', message: 'You can buy at most 2 of Copper Kettle in one order.');
        $this->assertStepper($page, 2);

        $this->item->forceFill(['max_per_order' => null])->save();
        CartLine::query()->sole()->update(['quantity' => CartLine::MAX_QUANTITY]);
        $page->call('addToCart', $this->item->id)->assertDispatched('cart-notify');
        $this->assertStepper($page, CartLine::MAX_QUANTITY);
    }

    /** Stock fell below the basket: one less is still too many, so − goes to what is left. */
    public function test_minus_still_works_when_the_stock_fell_below_the_basket(): void
    {
        $this->addToBasket($this->item, 6);
        $this->item->forceFill(['stock_qty' => 2])->save();

        $page = $this->screen('store')->call('takeOneOut', $this->item->id)
            ->assertDispatched('cart-notify', message: 'Only 2 of Copper Kettle left.');
        $this->assertStepper($page, 2);

        $this->item->forceFill(['stock_qty' => 0])->save();
        $page->call('takeOneOut', $this->item->id)
            ->assertDispatched('cart-notify', message: 'Copper Kettle removed from your cart.');
        $this->assertSame(0, CartLine::query()->count());
    }

    #[DataProvider('screens')]
    public function test_an_item_sold_by_its_options_keeps_choose_option(string $screen): void
    {
        $half = app(SaveItemVariantAction::class)->handle($this->item, VariantData::fromArray([
            'label' => 'Half', 'price_rupees' => '120', 'stock_qty' => 9, 'is_in_stock' => true,
        ]));
        $this->item->forceFill(['product_type' => 'variable'])->save();
        $this->addToBasket($half->refresh(), 2);

        $this->screen($screen)->assertSee('Choose Option')
            ->assertDontSeeHtml('class="cardstep"')->assertDontSeeHtml('to cart"')
            ->call('addToCart', $this->item->id)->assertRedirect($this->item->publicUrl());

        // An option is not a card, so its id is refused here.
        $this->screen($screen)->call('addToCart', $half->id)
            ->assertDispatched('cart-notify', message: 'That item is no longer available.');
        $this->assertSame(2, CartLine::query()->sole()->quantity);
    }

    #[DataProvider('screensWithServices')]
    public function test_a_service_is_booked_and_never_added(string $screen): void
    {
        $this->marketplaceCategory->forceFill(['business_type' => BusinessType::Service->value])->save();
        $this->item->forceFill(['kind' => ItemKind::Service->value, 'price_type' => 'fixed'])->save();
        app(SaveServicePackageAction::class)->handle($this->item->refresh(), ServicePackageData::fromArray([
            'name' => 'Basic', 'price_rupees' => '249', 'compare_at_rupees' => null,
            'duration_min_minutes' => 30, 'duration_max_minutes' => 60,
        ]));
        $this->screen($screen)->assertSee('Book Now')->assertDontSeeHtml('to cart"');

        $this->item->forceFill(['price_type' => 'quotation'])->save();
        $this->screen($screen)->assertSee('Request Quote')->call('addToCart', $this->item->id);

        $this->assertSame(0, CartLine::query()->count());
    }

    #[DataProvider('screens')]
    public function test_a_tampered_id_reaches_nothing(string $screen): void
    {
        $paused = $this->makePublishedItem('Paused Pan');
        $paused->forceFill(['is_paused' => true])->save();
        $unapproved = $this->makeRivalItem($this->makeRivalStore('cards'), 'Rival Pan');
        $draft = $this->makePublishedItem('Draft Pan');
        $draft->forceFill(['status' => 'draft'])->save();

        foreach ([$paused->id, $unapproved->id, $draft->id, 999999, -1] as $id) {
            $this->screen($screen)->call('addToCart', $id)
                ->assertDispatched('cart-notify', message: 'That item is no longer available.')
                ->call('takeOneOut', $id)->assertOk();
        }

        $this->assertSame(0, CartLine::query()->count());
    }

    /** The − looks in the signed-in customer's own baskets only. */
    public function test_minus_never_touches_another_customers_basket(): void
    {
        $other = User::query()->create([
            'name' => 'Other Shopper', 'email' => 'cards-other@zooneone.test', 'password' => 'password',
            'role' => UserRole::Customer, 'is_active' => true,
        ]);
        $this->addToBasket($this->item, 4, $other);

        $this->screen('store')->assertDontSeeHtml('class="cardstep"')->call('takeOneOut', $this->item->id);

        $this->assertSame(4, CartLine::query()->sole()->quantity);
    }

    /** A guest's Add on the store page is held through sign-in, like the listing's. */
    public function test_a_guest_adds_after_signing_in_and_returns_to_the_store_page(): void
    {
        Livewire::test(StoreProfile::class, ['id' => $this->store->id])
            ->assertSeeHtml('aria-label="Add Copper Kettle to cart"')
            ->call('addToCart', $this->item->id)
            ->assertRedirect(route('customer.login'));

        $this->assertTrue(app(PendingPurchase::class)->isWaiting());
        $this->assertSame(0, CartLine::query()->count());

        Livewire::test(LoginRegister::class)
            ->set('email', $this->customer->email)->set('password', 'password')->call('signIn')
            ->assertRedirect(route('customer.store', ['id' => $this->store->id]));

        $this->assertSame(1, CartLine::query()->sole()->quantity);
    }

    /** Signed out on another tab: − asks to sign in and changes nothing. */
    public function test_minus_without_a_session_asks_to_sign_in(): void
    {
        $this->addToBasket($this->item, 2);
        $page = $this->screen('category');
        auth()->logout();

        $page->call('takeOneOut', $this->item->id)->assertRedirect(route('customer.login'));

        $this->assertFalse(app(PendingPurchase::class)->isWaiting());
        $this->assertSame(2, CartLine::query()->sole()->quantity);
    }

    private function screen(string $screen): Testable
    {
        $this->actingAs($this->customer);

        return match ($screen) {
            'home' => Livewire::test(PopularProducts::class),
            'category' => Livewire::test(ItemListing::class, ['category' => 'biryani']),
            'search' => Livewire::withQueryParams(['q' => 'kettle'])->test(SearchResults::class),
            'store' => Livewire::test(StoreProfile::class, ['id' => $this->store->id]),
        };
    }

    private function address(string $screen): string
    {
        return match ($screen) {
            'home' => route('customer.home'),
            'category' => route('customer.catalog', ['category' => 'biryani']),
            'search' => route('customer.search', ['q' => 'kettle']),
            'store' => route('customer.store', ['id' => $this->store->id]),
        };
    }

    private function assertStepper(Testable $page, int $quantity): void
    {
        $page->assertSeeHtml('<span class="cardcount" aria-live="polite">'.$quantity.'</span>')
            ->assertSeeHtml('aria-label="One fewer Copper Kettle"')
            ->assertSeeHtml('aria-label="One more Copper Kettle"')
            ->assertDontSeeHtml('aria-label="Add Copper Kettle to cart"');
        $this->assertSame($quantity, CartLine::query()->sole()->quantity);
    }
}
