<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\Data\VariantData;
use App\Actions\Catalog\SaveItemVariantAction;
use App\Actions\Engagement\RecordItemViewAction;
use App\Actions\Engagement\SaveToWishlistAction;
use App\Enums\BusinessType;
use App\Models\CartLine;
use App\Models\Item;
use App\Models\WishlistItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Account\Livewire\LoginRegister;
use Modules\Customer\Catalog\Livewire\ItemDetail;
use Modules\Customer\Catalog\Livewire\RelatedItems;
use Modules\Customer\Engagement\Livewire\RecentlyViewed;
use Modules\Customer\Engagement\Livewire\Wishlist;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionProperty;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * Add, − N +, Buy Now and Choose Option on the cards of "More from this
 * store" and "You may also like", My Wishlist and Recently Viewed.
 *
 *   php artisan test --filter=SavedAndRelatedItemButtonsSmokeTest
 */
final class SavedAndRelatedItemButtonsSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    /** The product whose page holds the strips. */
    private Item $page;

    private Item $kettle;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('saved-buttons');
        $this->page = $this->makePublishedItem('Brass Lamp');
        $this->kettle = $this->makePublishedItem('Copper Kettle', '249');
    }

    /** @return array<string, array{class-string}> */
    public static function screens(): array
    {
        return ['strips' => [RelatedItems::class], 'wishlist' => [Wishlist::class], 'recently viewed' => [RecentlyViewed::class]];
    }

    #[DataProvider('screens')]
    public function test_a_product_goes_in_and_out_of_the_cart(string $screen): void
    {
        $card = $this->screen($screen);

        $card->assertSeeHtml('wire:click="addToCart('.$this->kettle->id.')"')->assertSeeHtml('wire:click="buyNow('.$this->kettle->id.')"')
            ->call('addToCart', $this->kettle->id)
            ->assertDispatched('cart-changed')->assertDispatched('cart-notify', message: 'Copper Kettle is in your basket.')
            ->assertSeeHtml('aria-label="Copper Kettle in your cart"')
            ->call('addToCart', $this->kettle->id);
        $this->assertSame(2, (int) CartLine::query()->sole()->quantity);

        $card->call('takeOneOut', $this->kettle->id)->assertSeeHtml('<span class="cardcount" aria-live="polite">1</span>')
            ->call('takeOneOut', $this->kettle->id)->assertDontSeeHtml('class="cardcount"');
        $this->assertSame(0, CartLine::query()->count());
    }

    #[DataProvider('screens')]
    public function test_buy_now_opens_the_checkout_of_that_shop(string $screen): void
    {
        $this->screen($screen)->call('buyNow', $this->kettle->id)
            ->assertRedirect(route('customer.checkout', ['buy' => CartLine::query()->sole()->id]));
        $this->assertSame((int) $this->kettle->id, (int) CartLine::query()->sole()->item_id);
    }

    #[DataProvider('screens')]
    public function test_food_has_the_same_buttons(string $screen): void
    {
        $this->marketplaceCategory->forceFill(['business_type' => BusinessType::Food->value])->save();
        $this->kettle->forceFill(['name' => 'Paneer Tikka', 'food_type' => 'veg', 'stock_qty' => null])->save();

        $this->screen($screen)->assertSee('Add Paneer Tikka to cart')->assertSee('Buy Now Paneer Tikka')
            ->call('addToCart', $this->kettle->id)->assertSee('Paneer Tikka in your cart');
    }

    #[DataProvider('screens')]
    public function test_one_that_sells_by_its_options_has_choose_option_only(string $screen): void
    {
        app(SaveItemVariantAction::class)->handle($this->kettle, VariantData::fromArray([
            'label' => 'Small', 'price_rupees' => '120', 'stock_qty' => 9, 'is_in_stock' => true,
        ]));
        $this->kettle->forceFill(['product_type' => 'variable'])->save();

        $this->screen($screen)->assertSee('Choose Option')
            ->assertDontSeeHtml('addToCart('.$this->kettle->id)->assertDontSeeHtml('buyNow('.$this->kettle->id);
    }

    #[DataProvider('screens')]
    public function test_one_no_longer_on_sale_is_refused_and_has_no_button(string $screen): void
    {
        $card = $this->screen($screen);

        foreach ([['stock_qty' => 0], ['stock_qty' => null, 'is_paused' => true], ['is_paused' => false, 'is_stock_blocked' => true]] as $change) {
            $this->kettle->forceFill($change)->save();
            $card->call('addToCart', $this->kettle->id)->assertDontSeeHtml('addToCart('.$this->kettle->id)
                ->assertDontSeeHtml('buyNow('.$this->kettle->id);
        }

        $card->call('buyNow', 999999)->assertNoRedirect();
        $this->assertSame(0, CartLine::query()->count());
    }

    public function test_an_unavailable_saved_item_keeps_remove(): void
    {
        $card = $this->screen(Wishlist::class);
        $this->kettle->forceFill(['stock_qty' => 0])->save();

        $card->call('$refresh')->assertSee('UNAVAILABLE')->assertSee('Out of stock')->assertSee('Remove')
            ->call('remove', $this->kettle->id)->assertDontSee('Copper Kettle');
        $this->assertSame(0, WishlistItem::query()->count());
    }

    public function test_the_pages_own_quantity_and_the_strips_do_not_disturb_each_other(): void
    {
        $detail = Livewire::actingAs($this->customer)->test(ItemDetail::class, ['id' => $this->page->id])->set('quantity', 3);
        $strips = $this->screen(RelatedItems::class)->call('addToCart', $this->kettle->id);

        $detail->call('$refresh')->assertSet('quantity', 3)->call('addToCart');
        $this->assertSame(
            [(int) $this->page->id => 3, (int) $this->kettle->id => 1],
            CartLine::query()->orderBy('item_id')->pluck('quantity', 'item_id')->map(intval(...))->all(),
        );
        // Changed elsewhere: the strips count again when they are told so.
        CartLine::query()->where('item_id', $this->kettle->id)->update(['quantity' => 5]);
        $strips->dispatch('cart-changed')->assertSeeHtml('<span class="cardcount" aria-live="polite">5</span>');
    }

    public function test_a_guest_signs_in_and_comes_back_to_the_product_with_it_added(): void
    {
        $this->get(route('customer.item', ['id' => $this->page->id]))->assertOk()->assertSee('Add Copper Kettle to cart');
        Livewire::test(RelatedItems::class, ['item' => $this->page])->call('addToCart', $this->kettle->id)
            ->assertRedirect(route('customer.login'));
        $this->assertSame(0, CartLine::query()->count());

        Livewire::test(LoginRegister::class)->set('email', $this->customer->email)->set('password', 'password')->call('signIn')
            ->assertRedirect(route('customer.item', ['id' => $this->page->id]));
        $this->assertSame((int) $this->kettle->id, (int) CartLine::query()->sole()->item_id);

        // The page is still that of its own product.
        $this->get(route('customer.item', ['id' => $this->page->id]))->assertOk()->assertSee('Copper Kettle is in your basket.')->assertSee('Brass Lamp');
    }

    public function test_the_page_of_the_strips_cannot_be_changed_by_the_browser(): void
    {
        $this->assertNotSame([], (new ReflectionProperty(RelatedItems::class, 'itemId'))->getAttributes(Locked::class));
    }

    public function test_another_customers_list_is_not_shown(): void
    {
        app(SaveToWishlistAction::class)->handle($this->marketplaceAdmin, $this->kettle);

        Livewire::actingAs($this->customer)->test(Wishlist::class)->assertDontSee('Copper Kettle');
    }

    public function test_more_cards_cost_no_more_queries(): void
    {
        foreach (self::screens() as [$screen]) {
            $before = $this->queriesOf($screen);

            foreach (['Pan', 'Pot', 'Jar'] as $name) {
                $this->save($this->makePublishedItem($name.' '.class_basename($screen)));
            }

            $this->assertSame($before, $this->queriesOf($screen), $screen);
        }
    }

    private function queriesOf(string $screen): int
    {
        $this->screen($screen);
        DB::flushQueryLog();
        DB::enableQueryLog();
        Livewire::test($screen, $screen === RelatedItems::class ? ['item' => $this->page] : []);
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }

    private function screen(string $screen): Testable
    {
        $this->save($this->kettle);

        return Livewire::actingAs($this->customer)->test($screen, $screen === RelatedItems::class ? ['item' => $this->page] : []);
    }

    private function save(Item $item): void
    {
        app(SaveToWishlistAction::class)->handle($this->customer, $item);
        app(RecordItemViewAction::class)->handle($this->customer, $item);
    }
}
