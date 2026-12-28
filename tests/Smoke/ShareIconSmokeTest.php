<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Engagement\SaveToWishlistAction;
use App\Enums\BusinessType;
use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\ReadsShareIcons;
use Tests\TestCase;

/**
 * The share icon of products and food: on every card and on the details page,
 * for everybody. Services are Booking\ServiceShareIconSmokeTest.
 *
 *   php artisan test --filter=ShareIconSmokeTest
 */
final class ShareIconSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use ReadsShareIcons;
    use RefreshDatabase;

    private Item $item;

    private Item $other;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('share');
        $this->item = $this->makePublishedItem(name: 'Copper Kettle', price: '249');
        $this->other = $this->makePublishedItem(name: 'Brass Lamp');
    }

    public function test_a_guest_sees_it_on_every_product_card_and_on_the_details_page(): void
    {
        foreach ($this->pages() as $page) {
            $this->assertShareIcon($page, $this->item);
        }
    }

    public function test_a_customer_sees_it_there_and_in_the_account_lists(): void
    {
        $this->actingAs($this->customer);
        app(SaveToWishlistAction::class)->handle($this->customer, $this->item);

        // Opening the details page also puts it in Recently Viewed.
        foreach ([...$this->pages(), route('customer.account.wishlist'), route('customer.account.recently-viewed')] as $page) {
            $this->assertShareIcon($page, $this->item);
        }
    }

    public function test_a_seller_sees_it_without_the_heart(): void
    {
        $this->actingAs($this->owner)->assertShareIcon(route('customer.catalog', ['category' => 'biryani']), $this->item);
    }

    public function test_food_has_it_on_its_cards_and_details_page(): void
    {
        $this->marketplaceCategory->forceFill(['business_type' => BusinessType::Food->value])->save();
        $this->item->forceFill(['name' => 'Paneer Tikka', 'food_type' => 'veg', 'stock_qty' => null])->save();

        foreach ($this->pages('Paneer') as $page) {
            $this->assertShareIcon($page, $this->item);
        }
    }

    public function test_the_link_carries_nothing_of_the_page_it_is_on(): void
    {
        $this->assertSame(url('/i/'.$this->item->id), $this->item->publicUrl());

        $this->assertShareIcon(route('customer.catalog', ['category' => 'biryani', 'sort' => 'price-asc', 'from' => 'me']), $this->item);
        $this->assertShareIcon(route('customer.item', ['id' => $this->item->id, 'coupon' => 'MINE']), $this->item);
    }

    public function test_a_hostile_name_stays_text(): void
    {
        $hostile = 'Kettle"><script>alert(\'share\')</script>';
        $this->item->forceFill(['name' => $hostile])->save();
        $this->actingAs($this->customer);
        app(SaveToWishlistAction::class)->handle($this->customer, $this->item);

        foreach ([...$this->pages('Kettle'), route('customer.account.wishlist'), route('customer.account.recently-viewed')] as $page) {
            $this->assertShareIcon($page, $this->item);
            $this->get($page)->assertDontSee($hostile, false);
        }
    }

    public function test_a_saved_item_that_no_longer_opens_has_none(): void
    {
        app(SaveToWishlistAction::class)->handle($this->customer, $this->item);
        $this->item->forceFill(['is_stock_blocked' => true])->save();

        $this->actingAs($this->customer);
        $this->get(route('customer.account.wishlist'))->assertOk()->assertSee('Copper Kettle')->assertSee('UNAVAILABLE');
        $this->assertNoShareIcon(route('customer.account.wishlist'), $this->item);
    }

    /** @return list<string> every public page with this product's card, then its details page */
    private function pages(string $search = 'Copper'): array
    {
        return [
            route('customer.home'),
            route('customer.catalog', ['category' => 'biryani']),
            route('customer.search', ['q' => $search]),
            route('customer.store', ['id' => $this->store->id]),
            // "More from this store" and "You may also like" under another product.
            route('customer.item', ['id' => $this->other->id]),
            route('customer.item', ['id' => $this->item->id]),
        ];
    }
}
