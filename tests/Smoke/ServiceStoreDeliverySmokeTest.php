<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\BusinessType;
use App\Enums\DeliveryType;
use App\Models\Category;
use App\Models\Seller;
use Database\Seeders\PincodeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Admin\Seller\Livewire\SellerZoneForm;
use Modules\Seller\Store\Livewire\StoreCreateForm;
use Modules\Seller\Store\Livewire\StoreProfileForm;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * A service store is booked, not delivered: no screen asks it for a delivery
 * type, while product and food stores must still choose one.
 *
 *   php artisan test --filter=ServiceStoreDeliverySmokeTest
 */
final class ServiceStoreDeliverySmokeTest extends TestCase
{
    use BuildsACustomerBasket, RefreshDatabase;

    private const ASKS = 'How customers get their order';

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('service-store');
        $this->seed(PincodeSeeder::class);
    }

    public function test_a_service_store_is_created_without_a_delivery_type(): void
    {
        $this->addStore('service')->assertDontSee(self::ASKS)
            // Whatever the browser still holds or sends is ignored.
            ->set('form.delivery_type', 'drone')
            ->call('submit')->assertHasNoErrors();

        $store = Seller::query()->where('store_name', 'Second Store')->sole();
        $this->assertSame(BusinessType::Service, $store->businessType());
        $this->assertSame(DeliveryType::Seller, $store->delivery_type);
    }

    #[TestWith(['product'])]
    #[TestWith(['food'])]
    public function test_product_and_food_stores_still_need_one(string $type): void
    {
        $this->addStore($type)->assertSee(self::ASKS)
            ->set('form.delivery_type', '')->call('submit')
            ->assertHasErrors(['form.delivery_type' => 'required'])
            ->assertSee('Choose how customers get their order: delivery, pickup or both.')
            ->set('form.delivery_type', 'drone')->call('submit')
            ->assertHasErrors(['form.delivery_type' => 'in'])
            ->set('form.delivery_type', DeliveryType::Pickup->value)->call('submit')
            ->assertHasNoErrors();

        $this->assertSame(DeliveryType::Pickup, Seller::query()->where('store_name', 'Second Store')->sole()->delivery_type);
    }

    public function test_the_location_screens_do_not_ask_a_service_store(): void
    {
        $this->store->update(['category_id' => $this->root('service')->id, 'delivery_type' => DeliveryType::Pickup]);

        Livewire::actingAs($this->owner)->test(StoreProfileForm::class)
            ->assertDontSee('Home delivery')
            ->set('form.offers_delivery', false)->set('form.offers_pickup', false)
            ->set('form.lat', '18.6')->call('submit')->assertHasNoErrors();

        Livewire::actingAs($this->marketplaceAdmin)->test(SellerZoneForm::class, ['id' => $this->store->id])
            ->assertDontSee('Delivery mode')
            ->set('form.delivery_type', 'drone')
            ->set('form.lng', '73.9')->call('submit')->assertHasNoErrors();

        $this->store->refresh();
        $this->assertSame(DeliveryType::Pickup, $this->store->delivery_type);
        $this->assertSame(['18.6000000', '73.9000000'], [$this->store->lat, $this->store->lng]);
    }

    public function test_a_service_store_shows_no_delivery_wording(): void
    {
        $this->store->update(['delivery_type' => DeliveryType::Seller, 'delivery_fee_paise' => 0]);
        $page = route('customer.store', ['id' => $this->store->id]);

        $this->get($page)->assertOk()->assertSee('Seller delivers')->assertSee('Free Delivery');

        $this->store->update(['category_id' => $this->root(BusinessType::Service->value)->id]);

        foreach ([$page, route('customer.stores')] as $url) {
            $this->get($url)->assertOk()->assertSee($this->store->store_name)
                ->assertDontSee('Seller delivers')->assertDontSee('Free Delivery');
        }
    }

    public function test_all_three_business_types_are_offered_even_without_categories(): void
    {
        Category::query()->whereIn('business_type', ['food', 'service'])->update(['is_active' => false]);

        Livewire::actingAs($this->owner)->test(StoreCreateForm::class)
            ->assertSeeInOrder(['Product', 'Food', 'Service'])
            ->assertSeeHtml('value="food"')->assertSeeHtml('value="service"')
            ->set('form.business_type', 'food')
            ->assertSee('ZooneOne has no Food categories yet.')
            ->call('submit')
            ->assertHasErrors(['form.category_id' => 'required'])->assertHasNoErrors(['form.business_type'])
            ->set('form.business_type', 'drone')->call('submit')
            ->assertHasErrors('form.business_type');
    }

    private function addStore(string $type): Testable
    {
        $category = $this->root($type);

        return Livewire::actingAs($this->owner)->test(StoreCreateForm::class)
            ->set('form.business_type', $type)->set('form.category_id', (string) $category->id)
            ->set('form.store_name', 'Second Store')->set('form.phone', '9876543210')
            ->set('form.address_line', '12 Shivaji Road')->set('form.address_line_2', 'Kothrud')
            ->set('form.city', 'Pune')->set('form.district', 'Pune')
            ->set('form.state', 'Maharashtra')->set('form.pincode', '411001');
    }

    private function root(string $type): Category
    {
        return Category::query()->create([
            'business_type' => $type, 'name' => "Second {$type}", 'slug' => "second-{$type}", 'sort_order' => 1, 'is_active' => true,
        ]);
    }
}
