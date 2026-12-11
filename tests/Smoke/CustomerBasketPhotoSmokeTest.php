<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * Item photos on the /cart and /checkout screens. A photo the seller uploaded
 * is stored as `products/{sellerId}/{random}.webp` on the public disk and must
 * reach the page as its /uploads/… URL (via ItemPhotoUrl); a variant with no
 * photo of its own shows its product's; anything unsafe falls back.
 *
 *   php artisan test --filter=CustomerBasketPhotoSmokeTest
 */
final class CustomerBasketPhotoSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    private Item $item;

    private string $stored;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('basket-photo');

        $this->item = $this->makePublishedItem(price: '200');
        $this->stored = 'products/'.$this->store->id.'/abc123XYZ.webp';
        $this->item->update(['image_path' => $this->stored]);
    }

    public function test_the_cart_shows_the_uploaded_photo(): void
    {
        $this->addToBasket($this->item->refresh(), 1);

        $this->actingAs($this->customer)
            ->get(route('customer.cart'))
            ->assertOk()
            ->assertSee('class="productimg" src="'.url('/uploads/'.$this->stored).'"', false);
    }

    public function test_the_checkout_summary_shows_the_uploaded_photo(): void
    {
        $this->addToBasket($this->item->refresh(), 1);
        $this->makeAddress();

        $this->actingAs($this->customer)
            ->get(route('customer.checkout'))
            ->assertOk()
            ->assertSee('class="thumb" src="'.url('/uploads/'.$this->stored).'"', false);
    }

    public function test_a_variant_without_a_photo_borrows_its_products(): void
    {
        $variant = $this->makePublishedItem(name: 'Family pack 5 kg', price: '900');
        $variant->update(['parent_item_id' => $this->item->id, 'image_path' => null]);

        $this->addToBasket($variant->refresh(), 1);
        $this->makeAddress();

        $this->actingAs($this->customer)->get(route('customer.cart'))
            ->assertOk()
            ->assertSee('/uploads/'.$this->stored, false);

        $this->actingAs($this->customer)->get(route('customer.checkout'))
            ->assertOk()
            ->assertSee('/uploads/'.$this->stored, false);
    }

    public function test_an_unsafe_path_falls_back_to_the_placeholder_and_letter_thumb(): void
    {
        $this->item->update(['image_path' => 'javascript:alert(1)']);
        $this->addToBasket($this->item->refresh(), 1);
        $this->makeAddress();

        $this->actingAs($this->customer)->get(route('customer.cart'))
            ->assertOk()
            ->assertSee('class="productimg" src="'.asset('assets/customer/placeholder.svg').'"', false)
            ->assertDontSee('javascript:alert', false);

        $this->actingAs($this->customer)->get(route('customer.checkout'))
            ->assertOk()
            ->assertSee('thumb ckthumb', false)
            ->assertDontSee('javascript:alert', false);
    }
}
