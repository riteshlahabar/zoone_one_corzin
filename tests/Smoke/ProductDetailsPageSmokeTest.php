<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\Data\VariantData;
use App\Actions\Catalog\SaveItemVariantAction;
use App\Actions\Catalog\UpsertItemAction;
use App\Enums\SellerStatus;
use App\Models\Item;
use App\Models\ItemImage;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * The full product page at /i/{id} (10-12-2026): gallery, compare-at price,
 * store link, return policy, order cap, reviews, "more from this store" —
 * and every product card on the storefront linking to it.
 *
 *   php artisan test --filter=ProductDetailsPageSmokeTest
 */
final class ProductDetailsPageSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('pdp');

        $this->item = $this->makePublishedItem(name: 'Basmati Rice', price: '499');
        $this->item->forceFill([
            'compare_at_price_paise' => 59900,
            'image_path' => 'https://cdn.example.test/rice-cover.jpg',
            'specifications' => [['label' => 'Grain length', 'value' => 'Extra long']],
            'return_policy' => 'Replace within 2 days if the pack is damaged.',
            'max_per_order' => 3,
        ])->save();

        ItemImage::query()->forceCreate(['item_id' => $this->item->id, 'path' => 'https://cdn.example.test/rice-back.jpg', 'position' => 1]);
    }

    private function url(Item $item): string
    {
        return route('customer.item', ['id' => $item->id]);
    }

    public function test_a_published_item_renders_every_key_part(): void
    {
        (new Review)->forceFill([
            'customer_id' => $this->customer->id, 'seller_id' => $this->store->id,
            'item_id' => $this->item->id, 'rating' => 5, 'body' => 'Cooks beautifully.', 'status' => 'published',
        ])->save();
        $sibling = $this->makePublishedItem(name: 'Toor Dal', price: '180');

        $this->get($this->url($this->item))
            ->assertOk()
            ->assertSee('Basmati Rice')
            ->assertSee("\u{20B9}499.00")
            // Compare-at price, struck through, with a whole-percent saving.
            ->assertSee("\u{20B9}599.00")
            ->assertSee('16% OFF')
            // Gallery: cover plus the item_images row, as a thumbnail rail.
            ->assertSee('https://cdn.example.test/rice-cover.jpg', escape: false)
            ->assertSee('https://cdn.example.test/rice-back.jpg', escape: false)
            ->assertSee('class="thumbs"', escape: false)
            ->assertSee('Sold by')
            ->assertSee(route('customer.store', ['id' => $this->store->id]), escape: false)
            ->assertSee('Replace within 2 days if the pack is damaged.')
            ->assertSee('Limit 3 per order')
            ->assertSee('Reviews (1)')
            ->assertSee('More from '.$this->store->store_name)
            ->assertSee($this->url($sibling), escape: false)
            ->assertSee('Check delivery availability');
    }

    public function test_no_photo_draws_the_placeholder_and_unsafe_gallery_paths_are_dropped(): void
    {
        $this->item->forceFill(['image_path' => null, 'compare_at_price_paise' => null])->save();
        ItemImage::query()->where('item_id', $this->item->id)->update(['path' => 'javascript:alert(1)']);

        $this->get($this->url($this->item))
            ->assertOk()
            ->assertSee('assets/customer/placeholder.svg', escape: false)
            ->assertDontSee('javascript:alert(1)', escape: false)
            ->assertDontSee('class="thumbs"', escape: false)
            ->assertDontSee('% OFF');
    }

    public function test_an_unpublished_item_is_a_404(): void
    {
        $draft = app(UpsertItemAction::class)->handle(ItemData::fromArray([
            'seller_id' => $this->store->id, 'category_id' => $this->category->id,
            'name' => 'Draft Ghee', 'unit_label' => '1 L', 'price_rupees' => '600',
        ]));

        $this->get($this->url($draft))->assertNotFound()->assertDontSee('Draft Ghee');
    }

    public function test_an_item_of_a_hidden_store_is_a_404(): void
    {
        $this->store->forceFill(['status' => SellerStatus::Suspended->value])->save();

        $this->get($this->url($this->item))->assertNotFound()->assertDontSee('Basmati Rice');
    }

    public function test_product_cards_on_home_listing_and_store_link_to_the_page(): void
    {
        $url = $this->url($this->item);

        $this->get(route('customer.home'))->assertOk()->assertSee($url, escape: false);
        $this->get(route('customer.catalog', ['category' => $this->category->slug]))
            ->assertOk()->assertSee($url, escape: false);
        $this->get(route('customer.store', ['id' => $this->store->id]))
            ->assertOk()->assertSee($url, escape: false);
    }

    public function test_a_cart_line_for_a_variant_links_to_its_product_page_not_a_404(): void
    {
        $variant = app(SaveItemVariantAction::class)->handle($this->item, VariantData::fromArray([
            'label' => '5 kg', 'price_rupees' => '2299', 'stock_qty' => '10',
        ]));
        $this->addToBasket($variant);

        $this->get($this->url($variant))->assertNotFound();

        $this->actingAs($this->customer)
            ->get(route('customer.cart'))
            ->assertOk()
            ->assertSee($this->url($this->item), escape: false)
            ->assertDontSee($this->url($variant).'"', escape: false);
    }
}
