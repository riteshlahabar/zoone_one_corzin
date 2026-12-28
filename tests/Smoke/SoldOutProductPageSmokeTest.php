<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Cart\AddToCartAction;
use App\Enums\ItemStatus;
use App\Enums\SellerStatus;
use App\Exceptions\CartLineDeniedException;
use App\Models\CartLine;
use App\Models\Item;
use App\Models\WishlistItem;
use App\Repositories\Contracts\ItemRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Catalog\Livewire\ItemDetail;
use Modules\Customer\Engagement\Livewire\WishlistButton;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\TestCase;

/**
 * A sold-out product keeps its page: it says "Out of stock" and cannot be
 * bought. Everything hidden for another reason stays "not found".
 *
 *   php artisan test tests/Smoke/SoldOutProductPageSmokeTest.php
 */
final class SoldOutProductPageSmokeTest extends TestCase
{
    use BuildsAnOrder, RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildOrderFixture('sold-out');
        $this->item = $this->makePublishedItem('Last tin of ghee');
        $this->item->update(['stock_qty' => 0]);
    }

    public function test_the_page_opens_says_so_and_refuses_the_basket(): void
    {
        $this->get($this->item->publicUrl())->assertOk()
            ->assertSee('Last tin of ghee')->assertSee('Out of stock')
            // The shop's other items below have a Buy Now of their own.
            ->assertDontSee('Add to Cart')->assertDontSee('wire:click="buyNow"', false)->assertDontSee('In stock');

        // The buttons are gone, but the call can still be posted.
        foreach (['addToCart', 'buyNow'] as $button) {
            Livewire::actingAs($this->customer)->test(ItemDetail::class, ['id' => $this->item->id])
                ->call($button)->assertNoRedirect()->assertSet('noticeFailed', true)
                ->assertSet('notice', 'Last tin of ghee is not available right now — Out of stock.');
        }
        $this->assertSame(0, CartLine::query()->count());

        $this->expectException(CartLineDeniedException::class);
        app(AddToCartAction::class)->handle($this->customer, $this->item->refresh());
    }

    public function test_the_seller_switch_and_sold_out_options_open_too(): void
    {
        $this->item->update(['stock_qty' => null, 'is_in_stock' => false]);
        $this->get($this->item->publicUrl())->assertOk()->assertSee('Out of stock');

        $this->item->update(['is_in_stock' => true]);
        $this->get($this->item->publicUrl())->assertOk()->assertSee('Add to Cart')->assertDontSee('Out of stock');
    }

    public function test_it_can_still_be_saved_for_later(): void
    {
        Livewire::actingAs($this->customer)->test(WishlistButton::class, ['itemId' => $this->item->id])->call('toggle')->assertOk();
        $this->assertSame(1, WishlistItem::query()->count());
    }

    public function test_it_stays_out_of_the_lists(): void
    {
        $items = app(ItemRepositoryContract::class);

        $this->assertNull($items->findPubliclyListed((int) $this->item->id));
        $this->assertSame(0, $items->publicListingQuery([(int) $this->category->id])->count());
        $this->assertSame(0, $items->publicShelfForSeller((int) $this->store->id)->count());
        $this->assertCount(0, $items->latestPubliclyListed(10));
    }

    public function test_hidden_for_any_other_reason_is_still_not_found(): void
    {
        $page = fn () => $this->get(route('customer.item', ['id' => $this->item->id]));

        foreach ([ItemStatus::Draft, ItemStatus::PendingReview, ItemStatus::Rejected] as $status) {
            $this->item->forceFill(['status' => $status->value])->save();
            $page()->assertNotFound()->assertDontSee('Last tin of ghee');
        }

        $this->item->forceFill(['status' => ItemStatus::Published->value, 'is_stock_blocked' => true])->save();
        $page()->assertNotFound();
        $this->item->forceFill(['is_stock_blocked' => false])->save();
        $page()->assertOk();

        $this->store->forceFill(['is_published' => false])->save();
        $page()->assertNotFound();
        $this->store->forceFill(['is_published' => true, 'status' => SellerStatus::Suspended->value])->save();
        $page()->assertNotFound();
        $this->store->forceFill(['status' => SellerStatus::Approved->value])->save();
        $this->store->account->forceFill(['status' => SellerStatus::Suspended->value])->save();
        $page()->assertNotFound();
    }
}
