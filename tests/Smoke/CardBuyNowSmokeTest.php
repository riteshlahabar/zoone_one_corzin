<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\Data\VariantData;
use App\Actions\Catalog\SaveItemVariantAction;
use App\Enums\ItemKind;
use App\Enums\UserRole;
use App\Models\CartLine;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Account\Livewire\LoginRegister;
use Modules\Customer\Catalog\Livewire\ItemListing;
use Modules\Customer\Checkout\Livewire\CheckoutPage;
use Modules\Customer\Home\Livewire\PopularProducts;
use Modules\Customer\Search\Livewire\SearchResults;
use Modules\Customer\Store\Livewire\StoreProfile;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * Buy Now beside Add on the product cards of the home page, /c/{category},
 * /search and /stores/{id}: checkout opens for that item alone. The item
 * page's own Buy Now is BuyNowSmokeTest.
 *
 *   php artisan test --filter=CardBuyNowSmokeTest
 */
final class CardBuyNowSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    private Item $kettle;

    private Item $rice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('card-buy');
        $this->kettle = $this->makePublishedItem('Copper Kettle', '249');
        $this->rice = $this->makePublishedItem('Rice bag', '100');
    }

    /** @return array<string, array{0: string}> */
    public static function screens(): array
    {
        return ['home' => ['home'], 'category' => ['category'], 'search' => ['search'], 'store' => ['store']];
    }

    #[DataProvider('screens')]
    public function test_it_adds_one_and_opens_checkout_for_it_alone(string $screen): void
    {
        $this->addToBasket($this->rice, 2);
        $this->lineOf($this->rice)->update(['selected' => false]);

        $page = $this->screen($screen)
            ->assertSeeHtml('aria-label="Add Copper Kettle to cart"')
            ->assertSeeHtml('aria-label="Buy Now Copper Kettle"')
            ->call('buyNow', $this->kettle->id);

        $page->assertRedirect(route('customer.checkout', ['buy' => $this->lineOf($this->kettle)->id]));

        // The end of a double click buys no more than its start.
        $page->call('buyNow', $this->kettle->id);
        $this->assertSame(1, $this->lineOf($this->kettle)->quantity);

        $this->assertSame([2, false], [$this->lineOf($this->rice)->quantity, $this->lineOf($this->rice)->selected]);
    }

    #[DataProvider('screens')]
    public function test_what_is_in_the_cart_already_is_bought_as_it_is(string $screen): void
    {
        $this->addToBasket($this->kettle, 3);
        $this->lineOf($this->kettle)->update(['selected' => false]);
        $line = $this->lineOf($this->kettle);

        $this->screen($screen)->call('buyNow', $this->kettle->id)
            ->assertRedirect(route('customer.checkout', ['buy' => $line->id]));

        $this->assertSame([3, false], [$line->refresh()->quantity, $line->selected]);
    }

    public function test_the_order_takes_only_that_item_out_of_the_cart(): void
    {
        $this->makeAddress();
        $this->addToBasket($this->kettle, 3);
        $this->addToBasket($this->rice, 1);
        $this->screen('store')->call('buyNow', $this->kettle->id);

        Livewire::withQueryParams(['buy' => (string) $this->lineOf($this->kettle)->id])->test(CheckoutPage::class)
            ->assertSee('only this item is ordered')
            ->call('placeOrder');

        $line = Order::query()->sole()->lines()->sole();
        $this->assertSame(['Copper Kettle', 3], [$line->item_name, (int) $line->quantity]);
        $this->assertSame([1, true], [CartLine::query()->sole()->quantity, $this->lineOf($this->rice)->selected]);
    }

    #[DataProvider('screens')]
    public function test_a_cart_above_the_stock_or_the_limit_stays_on_the_page_and_says_so(string $screen): void
    {
        $this->addToBasket($this->kettle, 3);

        $this->kettle->forceFill(['stock_qty' => 2])->save();
        $this->screen($screen)->call('buyNow', $this->kettle->id)->assertNoRedirect()
            ->assertDispatched('cart-notify', message: 'Only 2 of Copper Kettle left.');

        $this->kettle->forceFill(['stock_qty' => null, 'max_per_order' => 1])->save();
        $this->screen($screen)->call('buyNow', $this->kettle->id)->assertNoRedirect()
            ->assertDispatched('cart-notify', message: 'You can buy at most 1 of Copper Kettle in one order.');

        $this->assertSame(3, $this->lineOf($this->kettle)->quantity);
    }

    #[DataProvider('screens')]
    public function test_what_cannot_be_bought_is_refused_like_add(string $screen): void
    {
        $half = $this->sellByOptions($this->rice);
        $service = $this->makePublishedItem('Kettle cleaning');
        $service->forceFill(['kind' => ItemKind::Service->value])->save();
        // In the cart from before, and gone since.
        $this->addToBasket($this->kettle, 1);
        $page = $this->screen($screen);
        $this->kettle->forceFill(['is_paused' => true])->save();

        foreach ([$this->kettle->id, $half->id, 999999, -1] as $id) {
            $page->call('buyNow', $id)->assertNoRedirect()
                ->assertDispatched('cart-notify', message: 'That item is no longer available.');
        }

        $page->call('buyNow', $service->id)->assertNoRedirect()->assertDispatched('cart-notify');
        $this->assertSame($this->kettle->id, CartLine::query()->sole()->item_id);

        // Sold by its options only: no Buy Now, and a tampered one opens its page.
        $this->screen($screen)->assertDontSeeHtml('aria-label="Buy Now Rice bag"')
            ->call('buyNow', $this->rice->id)->assertRedirect($this->rice->publicUrl());
    }

    public function test_it_never_reaches_another_customers_cart(): void
    {
        $other = User::query()->create([
            'name' => 'Other Shopper', 'email' => 'card-buy-other@zooneone.test', 'password' => 'password',
            'role' => UserRole::Customer, 'is_active' => true,
        ]);
        $theirs = $this->addToBasket($this->kettle, 4, $other)->lines->sole();

        $this->screen('home')->assertDontSeeHtml('class="cardstep"')->call('buyNow', $this->kettle->id);

        $mine = CartLine::query()->whereKeyNot($theirs->id)->with('cart')->sole();
        $this->assertSame([$this->customer->id, 1], [$mine->cart->customer_id, $mine->quantity]);
        $this->assertSame(4, $theirs->refresh()->quantity);
    }

    /** @return array<string, array{0: int, 1: int}> in the account's cart already, then bought */
    public static function cartsBehindTheSignIn(): array
    {
        return ['empty' => [0, 1], 'three in it' => [3, 3]];
    }

    #[DataProvider('cartsBehindTheSignIn')]
    public function test_a_guest_signs_in_and_lands_on_checkout(int $before, int $bought): void
    {
        if ($before > 0) {
            $this->addToBasket($this->kettle, $before);
        }

        Livewire::test(PopularProducts::class)->call('buyNow', $this->kettle->id)->assertRedirect(route('customer.login'));

        $signedIn = $this->signIn();

        $signedIn->assertRedirect(route('customer.checkout', ['buy' => $this->lineOf($this->kettle)->id]));
        $this->assertSame($bought, CartLine::query()->sole()->quantity);
    }

    public function test_a_guests_item_sold_out_meanwhile_opens_its_page_with_the_reason(): void
    {
        Livewire::test(StoreProfile::class, ['id' => $this->store->id])->call('buyNow', $this->kettle->id);
        $this->kettle->forceFill(['is_in_stock' => false])->save();

        $this->signIn()->assertRedirect($this->kettle->publicUrl());

        $this->assertTrue(session('after_sign_in_notice')['failed']);
        $this->assertSame(0, CartLine::query()->count());
    }

    /** One customer's numbers never show to a guest, whose home page asks nothing about carts. */
    public function test_the_home_page_keeps_carts_apart_and_costs_a_guest_no_cart_query(): void
    {
        $this->addToBasket($this->kettle, 7);
        $this->actingAs($this->customer)->get(route('customer.home'))->assertOk()
            ->assertSee('<span class="cardcount" aria-live="polite">7</span>', false);

        auth()->logout();
        DB::enableQueryLog();
        $html = (string) $this->get(route('customer.home'))->assertOk()->getContent();
        $reads = collect(DB::getQueryLog())->filter(fn (array $q): bool => str_contains($q['query'], 'cart'));
        DB::disableQueryLog();

        $this->assertCount(0, $reads);
        $this->assertStringNotContainsString('class="cardstep"', $html);
        $this->assertStringContainsString('aria-label="Buy Now Copper Kettle"', $html);
        $this->assertStringContainsString('.cardbtns{', strstr($html, '</head>', true));
    }

    /** No button sits inside a link, and a name cannot break out of its label. */
    public function test_the_home_cards_are_links_beside_buttons_with_escaped_names(): void
    {
        $this->kettle->forceFill(['name' => 'Kettle "><script>alert(1)</script>'])->save();
        $html = Livewire::test(PopularProducts::class)->html();

        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertStringContainsString('aria-label="Buy Now Kettle &quot;&gt;&lt;script&gt;', $html);

        preg_match_all('~<a\b.*?</a>~s', $html, $links);
        $this->assertNotEmpty($links[0]);
        $this->assertStringNotContainsString('<button', implode('', $links[0]));
    }

    private function sellByOptions(Item $item): Item
    {
        $half = app(SaveItemVariantAction::class)->handle($item, VariantData::fromArray([
            'label' => 'Half', 'price_rupees' => '60', 'stock_qty' => 9, 'is_in_stock' => true,
        ]));
        $item->forceFill(['product_type' => 'variable'])->save();

        return $half;
    }

    private function signIn(): Testable
    {
        return Livewire::test(LoginRegister::class)
            ->set('email', $this->customer->email)->set('password', 'password')->call('signIn');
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

    private function lineOf(Item $item): CartLine
    {
        return CartLine::query()->where('item_id', $item->id)->sole();
    }
}
