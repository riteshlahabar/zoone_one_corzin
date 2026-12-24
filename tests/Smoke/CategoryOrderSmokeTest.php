<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\BusinessType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\User;
use App\Repositories\Contracts\CatalogRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Category\CategoryLevel;
use Modules\Admin\Category\Livewire\CategoryForm;
use Modules\Admin\Category\Livewire\CategoryList;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\TestCase;

/** Categories and subcategories are listed A to Z everywhere; the old stored sort order is ignored. */
final class CategoryOrderSmokeTest extends TestCase
{
    use BuildsASellerStore, RefreshDatabase;

    private Category $mango;

    protected function setUp(): void
    {
        parent::setUp();

        // The store's main category is "Marketplace product". Every old sort order runs Z to A.
        $this->buildApprovedStore('category-order');
        $this->category('Zebra Toys', 'product', 1);
        $this->mango = $this->category('Mango Market', 'product', 2);
        $this->category('Apple Store', 'product', 3);
        $this->category('Bakery', 'food', 4);
        $this->category('Aircon Repair', 'service', 0);

        foreach (['Zinc', 'Kesar', 'Alphonso'] as $order => $name) {
            $this->category($name, null, $order, $this->mango);
        }
    }

    public function test_customer_pages_list_them_a_to_z_inside_each_business_type(): void
    {
        $order = ['Apple Store', 'Mango Market', 'Marketplace product', 'Zebra Toys', 'Bakery', 'Aircon Repair'];

        $groups = app(CatalogRepositoryContract::class)->publicDirectory();
        $this->assertSame($order, $groups->flatMap(fn (object $group) => $group->rootCategories->pluck('name'))->all());

        $this->get(route('customer.categories'))->assertOk()->assertSeeInOrder($order);
        $this->get(route('customer.catalog', ['category' => $this->mango->slug]))->assertOk()->assertSeeInOrder(['Alphonso', 'Kesar', 'Zinc']);
    }

    public function test_admin_and_seller_dropdowns_are_a_to_z(): void
    {
        $catalog = app(CatalogRepositoryContract::class);

        $this->assertSame(
            ['Product › Apple Store', 'Product › Mango Market', 'Product › Marketplace product', 'Product › Zebra Toys', 'Food › Bakery', 'Service › Aircon Repair'],
            array_values($catalog->rootCategoryOptions()),
        );
        $this->assertSame(['Apple Store', 'Mango Market', 'Marketplace product', 'Zebra Toys'], array_values($catalog->activeCategoryOptions(BusinessType::Product)));
        $this->assertSame(['Alphonso', 'Kesar', 'Zinc'], array_values($catalog->subcategoryOptions((int) $this->mango->id)));

        // The store's main category stays first, then its further ones A to Z.
        $apple = Category::query()->where('name', 'Apple Store')->sole();
        $this->category('Fuji', null, 0, $apple);
        $this->category('Own Shelf', null, 9, $this->marketplaceCategory);
        $this->store->extraCategories()->attach([$this->mango->id, $apple->id]);
        $this->assertSame(
            ['Marketplace product › Own Shelf', 'Apple Store › Fuji', 'Mango Market › Alphonso', 'Mango Market › Kesar', 'Mango Market › Zinc'],
            array_values($catalog->storeSubcategoryOptions($this->store->fresh())),
        );
    }

    public function test_the_admin_screens_have_no_sort_order(): void
    {
        $this->actingAs(User::query()->where('role', UserRole::Admin->value)->firstOrFail());

        foreach (CategoryLevel::cases() as $level) {
            Livewire::test(CategoryForm::class, ['level' => $level])->assertDontSee('Sort order');
            Livewire::test(CategoryList::class, ['level' => $level])->assertDontSee('Sort order')->call('openImport')->assertDontSee('Sort order');
        }

        Livewire::test(CategoryList::class, ['level' => CategoryLevel::Subcategory])->assertSeeInOrder(['Alphonso', 'Kesar', 'Zinc']);
    }

    private function category(string $name, ?string $type, int $order, ?Category $parent = null): Category
    {
        return Category::query()->create([
            'business_type' => $type, 'parent_id' => $parent?->id, 'name' => $name,
            'slug' => str($name)->slug()->value(), 'sort_order' => $order, 'is_active' => true,
        ]);
    }
}
