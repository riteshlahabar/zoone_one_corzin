<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\FavouriteStore;
use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\Customer\Catalog\Livewire\ItemDetail;
use Modules\Customer\Engagement\Livewire\FavouriteStores;
use Modules\Customer\Order\Livewire\OrderHistory;
use Modules\Seller\Catalog\Livewire\ItemList;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * A photo the seller uploaded shows wherever its item or store is drawn: the
 * chosen variation on the product page, the customer's order screens, the
 * favourite stores and the seller's own item list. Variation photo first, then
 * the product's, then the letter tile.
 *
 *   php artisan test --filter=UploadedPhotosEverywhereSmokeTest
 */
final class UploadedPhotosEverywhereSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    private Item $product;

    private Item $withPhoto;

    private Item $withoutPhoto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('photos-everywhere');

        $this->product = $this->makePublishedItem('Coffee beans');
        $this->product->update(['image_path' => $this->stored('product')]);
        $this->withPhoto = $this->makeVariant('250 g', $this->stored('variant'));
        $this->withoutPhoto = $this->makeVariant('500 g', null);
    }

    public function test_choosing_a_variation_shows_its_own_photo_and_back_again(): void
    {
        Livewire::test(ItemDetail::class, ['id' => $this->product->id])
            ->assertSeeHtml($this->mainPhoto('product'))
            ->assertDontSeeHtml($this->url('variant'))
            ->call('chooseOption', $this->withPhoto->id)
            ->assertSeeHtml($this->mainPhoto('variant'))
            // The product's own gallery stays reachable beside it.
            ->assertSeeHtml($this->url('product'))
            ->call('chooseOption', $this->withoutPhoto->id)
            ->assertSeeHtml($this->mainPhoto('product'))
            ->assertDontSeeHtml($this->url('variant'));
    }

    public function test_the_order_screens_show_the_line_photo_then_the_products_then_the_letter(): void
    {
        $plain = $this->makePublishedItem('Plain jar');
        $order = $this->makePlacedOrder([[$this->withPhoto, 1], [$this->withoutPhoto, 1], [$plain, 1]]);

        foreach (['customer.order', 'customer.order.confirmation', 'customer.order.tracking'] as $route) {
            $this->actingAs($this->customer)->get(route($route, ['id' => $order->id]))
                ->assertOk()
                ->assertSee($this->thumb('variant'), false)
                ->assertSee($this->thumb('product'), false)
                ->assertSee('<div class="thumb" aria-hidden="true">P</div>', false);
        }
    }

    public function test_the_orders_list_shows_an_item_photo_else_the_store_logo_without_extra_queries(): void
    {
        $plain = $this->makePublishedItem('Plain jar');
        $this->makePlacedOrder([[$plain, 1]]);

        // Neither the item nor the store has a picture: the letter tile stays.
        $this->assertStringContainsString('<div class="thumb" aria-hidden="true">S</div>', $this->ordersHtml());

        $this->store->update(['logo_path' => "stores/{$this->store->id}/logo-abc123.webp"]);
        $this->assertStringContainsString('class="thumb" src="'.$this->logoUrl().'"', $this->ordersHtml());

        $this->makePlacedOrder([[$plain, 1], [$this->withPhoto, 1]]);
        $before = $this->countQueries(fn () => $this->ordersHtml());
        $this->assertStringContainsString($this->thumb('variant'), $this->ordersHtml());

        $this->makePlacedOrder([[$this->withPhoto, 1]]);
        $this->makePlacedOrder([[$this->withoutPhoto, 2], [$plain, 1]]);
        $this->assertSame($before, $this->countQueries(fn () => $this->ordersHtml()), 'More orders, same number of queries.');
    }

    public function test_a_favourite_store_shows_its_logo_else_its_cover_else_the_letter(): void
    {
        FavouriteStore::query()->forceCreate(['customer_id' => $this->customer->id, 'seller_id' => $this->store->id]);
        $page = fn (): string => Livewire::actingAs($this->customer)->test(FavouriteStores::class)->html();

        $this->assertStringContainsString('<span class="eg-mono" aria-hidden="true">S</span>', $page());

        $this->store->update(['cover_path' => "stores/{$this->store->id}/cover-abc123.webp"]);
        $this->assertStringContainsString('/uploads/'.$this->store->cover_path, $page());

        $this->store->update(['logo_path' => "stores/{$this->store->id}/logo-abc123.webp"]);
        $html = $page();
        $this->assertStringContainsString($this->logoUrl(), $html);
        $this->assertStringNotContainsString('eg-mono" aria-hidden', $html);
    }

    public function test_the_seller_item_list_has_a_thumbnail_and_never_an_unsafe_one(): void
    {
        Livewire::actingAs($this->owner)->test(ItemList::class)
            ->assertSee('Image')
            ->assertSeeHtml('<img src="'.$this->url('product').'" alt="Coffee beans" width="40" height="40"');

        $this->product->update(['image_path' => 'javascript:alert(1)']);

        Livewire::actingAs($this->owner)->test(ItemList::class)->assertDontSeeHtml('javascript:alert');
    }

    private function makeVariant(string $unit, ?string $photo): Item
    {
        $variant = $this->makePublishedItem('Coffee beans '.$unit, '150');
        $variant->forceFill(['parent_item_id' => $this->product->id, 'unit_label' => $unit, 'image_path' => $photo])->save();

        return $variant->refresh();
    }

    private function stored(string $name): string
    {
        return "products/{$this->store->id}/{$name}.webp";
    }

    private function url(string $name): string
    {
        return url('/uploads/'.$this->stored($name));
    }

    private function logoUrl(): string
    {
        return url("/uploads/stores/{$this->store->id}/logo-abc123.webp");
    }

    private function thumb(string $name): string
    {
        return 'class="thumb" src="'.$this->url($name).'"';
    }

    private function mainPhoto(string $name): string
    {
        return '<img src="'.$this->url($name).'" :src="shots[active]"';
    }

    private function ordersHtml(): string
    {
        return Livewire::actingAs($this->customer)->test(OrderHistory::class)->html();
    }

    private function countQueries(callable $work): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $work();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }
}
