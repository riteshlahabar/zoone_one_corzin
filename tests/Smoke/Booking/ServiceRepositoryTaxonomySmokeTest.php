<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Enums\BusinessType;
use App\Enums\ItemKind;
use App\Models\Category;
use App\Models\Item;
use App\Repositories\Contracts\ServiceRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\TestCase;

/**
 * ServiceRepository reads the taxonomy by type and kind: a service is an item
 * of kind service under the Services or Both super-category. display_mode no
 * longer decides anything.
 *
 *   php artisan test --filter=ServiceRepositoryTaxonomySmokeTest
 */
final class ServiceRepositoryTaxonomySmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use RefreshDatabase;

    private ServiceRepositoryContract $services;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildServiceProvider('service-taxonomy');
        $this->services = app(ServiceRepositoryContract::class);
    }

    public function test_the_fixture_service_and_its_packages_are_kind_service(): void
    {
        $this->assertSame(ItemKind::Service, $this->service->refresh()->kind);
        $this->assertSame(ItemKind::Service, $this->basic->refresh()->kind);
        $this->assertSame(ItemKind::Service, $this->deep->refresh()->kind);
        $this->assertNotNull($this->services->findPublicService($this->service->id));
    }

    public function test_a_category_under_product_is_never_a_service_category(): void
    {
        $this->moveCategoryTo(BusinessType::Product);

        $this->assertSame([], $this->services->serviceCategories()->all());
        $this->assertNull($this->services->findServiceCategory('home-cleaning'));
        $this->assertNull($this->services->findPublicService($this->service->id));
    }

    public function test_a_product_kind_item_is_not_a_service(): void
    {
        $this->service->forceFill(['kind' => ItemKind::Product->value])->save();

        $this->assertNull($this->services->findPublicService($this->service->id));
        $this->assertSame([], $this->services->servicesForSellers([$this->store->id]));
        $this->assertSame(0, $this->services->providerDirectoryQuery()->count());
    }

    public function test_product_kind_children_are_not_bookable_packages(): void
    {
        Item::query()->where('parent_item_id', $this->service->id)
            ->update(['kind' => ItemKind::Product->value]);

        $this->assertNull($this->services->findPublicService($this->service->id));
    }

    public function test_an_inactive_marketplace_category_hides_its_services(): void
    {
        $this->marketplaceCategory->forceFill(['is_active' => false])->save();

        $this->assertSame([], $this->services->serviceCategories()->all());
        $this->assertNull($this->services->findPublicService($this->service->id));
    }

    /** The subcategory inherits the marketplace category's business type. */
    private function moveCategoryTo(BusinessType $type): void
    {
        $this->marketplaceCategory->forceFill(['business_type' => $type->value])->save();
    }
}
