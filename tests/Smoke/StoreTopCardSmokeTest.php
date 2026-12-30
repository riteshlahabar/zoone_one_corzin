<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\BusinessType;
use App\Enums\DeliveryType;
use App\Enums\SellerStatus;
use App\Models\Category;
use App\Models\Seller;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Concerns\BuildsEveryStatus;
use Tests\TestCase;

/**
 * The white card at the top of /stores/{id}: a row of boxes under the name,
 * with the delivery type said once on the page.
 *
 *   php artisan test --filter=StoreTopCardSmokeTest
 */
final class StoreTopCardSmokeTest extends TestCase
{
    use BuildsEveryStatus;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('top-card');
    }

    public function test_a_pickup_shop_without_a_minimum_says_each_thing_once(): void
    {
        $this->store->update(['delivery_type' => DeliveryType::Pickup, 'min_order_paise' => 0]);

        $this->assertSame([
            'New | No reviews yet', '0 | Products', 'No minimum | order', 'Self Pickup | How you get it', '~30 min | Prep time',
        ], $this->boxes($this->store));

        $page = $this->pageOf($this->store);
        $this->assertSame(1, substr_count($page, 'Self Pickup'), 'The delivery type is only in the row of boxes.');
        $this->assertStringNotContainsString('₹0.00', $page);
        $this->assertStringContainsString('Open now', $page);
    }

    public function test_a_real_minimum_and_a_delivery_price_stay_as_they_were(): void
    {
        $this->store->update(['delivery_type' => DeliveryType::Both, 'min_order_paise' => 12500000]);

        $boxes = $this->boxes($this->store);
        $this->assertContains('₹1,25,000.00 | Minimum order', $boxes);
        $this->assertContains('Delivery ₹30.00 | Self Pickup available', $boxes);
        $this->assertStringNotContainsString('Seller delivers', $this->pageOf($this->store));
    }

    public function test_a_service_store_and_a_lodge_have_only_their_own_boxes(): void
    {
        $service = $this->storeIn(SellerStatus::Approved, $this->root(BusinessType::Service), 'Asha Cleaning');
        $this->assertSame(['New | No reviews yet', '0 | Services'], $this->boxes($service));

        $lodge = $this->storeIn(SellerStatus::Approved, $this->root(BusinessType::Lodging), 'Lake Lodge');
        $this->row('lodging_room_types', ['seller_id' => $lodge->id, 'name' => 'Lake View Room', 'price_per_night_paise' => 150000, 'max_guests' => 2, 'photos' => '[]', 'is_active' => true]);
        $this->assertSame([], $this->boxes($lodge), 'Only the distance, for a customer with an address.');
    }

    public function test_the_distance_is_the_last_box_and_the_name_is_escaped(): void
    {
        $this->makeAddress();
        $this->actingAs($this->customer);
        $this->store->update(['store_name' => 'Ram <b>& Sons</b>']);

        $boxes = $this->boxes($this->store);
        $this->assertCount(6, $boxes);
        $this->assertStringEndsWith(' km | From your address', $boxes[5]);

        $page = $this->pageOf($this->store);
        $this->assertStringContainsString('Ram &lt;b&gt;&amp; Sons&lt;/b&gt;', $page);
        $this->assertStringNotContainsString('Ram <b>', $page);
    }

    /** @return list<string> every box of the row as "value | what it is" */
    private function boxes(Seller $store): array
    {
        preg_match_all('#<div class="stat">\s*<b>(.*?)</b>\s*<span>(.*?)</span>\s*</div>#s', $this->pageOf($store), $found, PREG_SET_ORDER);

        return array_map(fn (array $box): string => "{$box[1]} | {$box[2]}", $found);
    }

    private function pageOf(Seller $store): string
    {
        return (string) $this->get(route('customer.store', ['id' => $store->id]))->assertOk()->getContent();
    }

    private function root(BusinessType $type): Category
    {
        return Category::query()->create([
            'business_type' => $type->value, 'name' => "Root {$type->value}", 'slug' => "root-{$type->value}", 'sort_order' => 5, 'is_active' => true,
        ]);
    }
}
