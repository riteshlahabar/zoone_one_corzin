<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\BusinessType;
use App\Models\Category;
use App\Models\Seller;
use App\Models\User;
use Database\Seeders\PincodeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Attribute\Livewire\AttributeForm;
use Modules\Admin\Attribute\Livewire\AttributeList;
use Modules\Admin\Banner\Livewire\HomeBannerForm;
use Modules\Admin\Booking\Livewire\BookingList;
use Modules\Admin\Commission\Livewire\CommissionSlabForm;
use Modules\Admin\Order\Livewire\OrderList;
use Modules\Admin\Seller\Livewire\SellerCategoryForm;
use Modules\Admin\Seller\Livewire\SellerList;
use Modules\Admin\Seller\Livewire\SellerListings;
use Modules\Admin\Subscription\Livewire\SubscriptionPlanForm;
use Modules\Seller\Catalog\Livewire\ItemForm;
use Modules\Seller\Catalog\Livewire\ItemList;
use Modules\Seller\Catalog\Livewire\ServiceList;
use Modules\Seller\Store\Livewire\StoreCreateForm;
use Modules\Seller\Store\Livewire\StoreView;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\TestCase;

/**
 * Every category and subcategory dropdown is the one with a search box
 * (x-panel.search-select), and it is still an ordinary select to Livewire.
 *
 *   php artisan test --filter=SearchableCategorySelectSmokeTest
 */
final class SearchableCategorySelectSmokeTest extends TestCase
{
    use BuildsASellerStore, RefreshDatabase;

    private User $admin;

    private Category $books;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildApprovedStore('search-select');
        $this->seed(PincodeSeeder::class);
        $this->admin = User::query()->where('email', 'search-select-admin@zooneone.test')->firstOrFail();
        $this->books = $this->category('Books', BusinessType::Product);
    }

    /** @return array<string, array{class-string, string, string, string}> */
    public static function adminScreens(): array
    {
        return [
            'order filter' => [OrderList::class, 'filter-category', 'filters.category', 'category'],
            'booking filter' => [BookingList::class, 'filter-category', 'filters.category', 'category'],
            'store filter' => [SellerList::class, 'filter-category_id', 'filters.category_id', 'category'],
            'attribute filter' => [AttributeList::class, 'filter-category_id', 'filters.category_id', 'subcategory'],
            'attribute form' => [AttributeForm::class, 'field-category_id', 'form.category_id', 'subcategory'],
            'commission form' => [CommissionSlabForm::class, 'field-category_id', 'form.category_id', 'category'],
            'plan form' => [SubscriptionPlanForm::class, 'field-category_ids', 'form.category_ids', 'category'],
        ];
    }

    #[DataProvider('adminScreens')]
    public function test_an_admin_category_dropdown_has_a_search_box(string $screen, string $id, string $model, string $noun): void
    {
        $this->assertSearchable(Livewire::actingAs($this->admin)->test($screen)->html(), $id, $model, $noun);
    }

    public function test_the_admin_screens_of_one_store_and_the_subcategory_screens_have_it_too(): void
    {
        $this->actingAs($this->admin);

        $store = ['id' => $this->store->id];
        $this->assertSearchable(Livewire::test(SellerCategoryForm::class, $store)->html(), 'field-category_id', 'form.category_id', 'category');
        $this->assertSearchable(Livewire::test(SellerListings::class, $store)->html(), 'filter-category_id', 'filters.category_id', 'subcategory');
        $this->assertSearchable($this->get(route('admin.subcategory.index'))->assertOk()->getContent(), 'filter-parent_id', 'filters.parent_id', 'category');
        $this->assertSearchable($this->get(route('admin.subcategory.create'))->assertOk()->getContent(), 'field-parent_id', 'form.parent_id', 'category');
        $this->assertSearchable(Livewire::test(HomeBannerForm::class)->set('form.link_type', 'category')->html(), 'field-link_target_id', 'form.link_target_id', 'category');

        $this->category('Cleaning', BusinessType::Service);
        $this->assertSearchable($this->get(route('admin.booking-question.index'))->assertOk()->getContent(), 'qCategory', 'categoryId', 'category');
    }

    public function test_the_seller_lists_and_forms_have_it(): void
    {
        $this->subcategory($this->marketplaceCategory, 'Cheese');
        $this->actingAs($this->owner);

        $this->assertSearchable(Livewire::test(ItemList::class)->html(), 'filter-category_id', 'filters.category_id', 'subcategory');
        $this->assertSearchable(Livewire::test(ItemForm::class)->html(), 'field-category_id', 'form.category_id', 'subcategory');
        // The store page lists the categories only; another active one of the type (Books) is not offered.
        Livewire::test(StoreView::class, ['id' => $this->store->id])
            ->assertSee($this->marketplaceCategory->name)
            ->assertDontSee('Add a category')->assertDontSeeHtml('addCategory');
        $this->assertSearchable(Livewire::test(StoreCreateForm::class)->html(), 'field-category_id', 'form.category_id', 'category');

        $this->marketplaceCategory->forceFill(['business_type' => BusinessType::Service->value])->save();
        $this->actingAs($this->owner->fresh());
        $this->assertSearchable(Livewire::test(ServiceList::class)->html(), 'filter-category_id', 'filters.category_id', 'subcategory');
        $this->assertSearchable($this->get(route('seller.service.create'))->assertOk()->getContent(), 'field-category_id', 'form.category_id', 'subcategory');
    }

    public function test_the_category_list_follows_the_business_type_and_the_subcategories_follow_the_category(): void
    {
        $bakery = $this->category('Bakery', BusinessType::Food);
        $this->subcategory($this->books, 'Novels');

        Livewire::actingAs($this->owner)->test(StoreCreateForm::class)
            ->set('form.business_type', 'product')
            ->assertSeeHtml($this->option($this->books))->assertDontSeeHtml($this->option($bakery))
            ->assertSee('Choose a category to see its subcategories.')
            ->set('form.category_id', (string) $this->books->id)
            ->assertSee('Novels')->assertDontSee('Search subcategory')
            ->set('form.business_type', 'food')
            ->assertSet('form.category_id', '')
            ->assertSeeHtml($this->option($bakery))->assertDontSeeHtml($this->option($this->books))
            ->assertDontSee('Novels');
    }

    public function test_a_long_list_of_subcategories_gets_its_own_search_box(): void
    {
        foreach (range(1, 7) as $n) {
            $this->subcategory($this->books, "Shelf {$n}");
        }

        Livewire::actingAs($this->owner)->test(StoreCreateForm::class)
            ->set('form.business_type', 'product')->set('form.category_id', (string) $this->books->id)
            ->assertSee('7 subcategories')->assertSee('Shelf 7')->assertSee('Search subcategory');
    }

    public function test_a_chosen_category_saves_and_a_tampered_one_is_still_refused(): void
    {
        $bakery = $this->category('Bakery', BusinessType::Food);
        $form = Livewire::actingAs($this->owner)->test(StoreCreateForm::class)
            ->set('form.business_type', 'product')
            ->set('form.store_name', 'Page Turner')->set('form.phone', '9876543210')
            ->set('form.address_line', '12 Shivaji Road')->set('form.address_line_2', 'Kothrud')
            ->set('form.city', 'Pune')->set('form.district', 'Pune')
            ->set('form.state', 'Maharashtra')->set('form.pincode', '411001');

        // Nothing chosen, a category of another business type, and one that does not exist.
        foreach (['' => 'required', (string) $bakery->id => 'in', '999999' => 'in'] as $posted => $rule) {
            $form->set('form.category_id', (string) $posted)->call('submit')
                ->assertHasErrors(['form.category_id' => $rule])
                ->assertDispatched('crud-focus-invalid', field: 'category_id')
                ->assertSeeHtml('id="field-category_id-error"');
            $this->assertMatchesRegularExpression('/<select id="field-category_id"[^>]*is-invalid/', $form->html());
        }

        $form->set('form.category_id', (string) $this->books->id)->call('submit')->assertHasNoErrors();

        $this->assertSame($this->books->id, (int) Seller::query()->where('store_name', 'Page Turner')->firstOrFail()->category_id);
    }

    public function test_a_category_name_is_escaped(): void
    {
        $this->category('<script>alert(1)</script>', BusinessType::Product);

        Livewire::actingAs($this->owner)->test(StoreCreateForm::class)->set('form.business_type', 'product')
            ->assertSeeHtml('&lt;script&gt;alert(1)&lt;/script&gt;')->assertDontSeeHtml('<script>alert(1)</script>');
    }

    public function test_a_panel_page_loads_the_scripts_the_dropdown_needs(): void
    {
        $page = $this->actingAs($this->owner)->get(route('seller.stores.create'))->assertOk()->getContent();

        foreach (['js/zooneone-search-text.js', 'js/zooneone-search-select.js', 'js/zooneone-filter-list.js', 'css/zooneone-search-select.css'] as $file) {
            $this->assertStringContainsString("assets/{$file}?v=", $page);
            $this->assertFileExists(public_path("assets/{$file}"));
        }
    }

    private function assertSearchable(string $html, string $id, string $model, string $noun): void
    {
        $this->assertMatchesRegularExpression(
            '/<zo-search-select\b(?:(?!<\/zo-search-select>).)*aria-label="Search '.$noun.'"(?:(?!<\/zo-search-select>).)*<select id="'.preg_quote($id, '/').'"[^>]*wire:model(?:\.live)?="'.preg_quote($model, '/').'"/s',
            $html,
        );
        $this->assertStringContainsString("No {$noun} found", $html);
        $this->assertSame(1, substr_count($html, 'id="'.$id.'"'));
    }

    private function option(Category $category): string
    {
        return '<option value="'.$category->id.'">'.$category->name.'</option>';
    }

    private function category(string $name, BusinessType $type): Category
    {
        return Category::query()->create([
            'business_type' => $type->value, 'name' => $name, 'slug' => str($name)->slug().'-'.$type->value, 'sort_order' => 1, 'is_active' => true,
        ]);
    }

    private function subcategory(Category $parent, string $name): Category
    {
        return Category::query()->create([
            'parent_id' => $parent->id, 'name' => $name, 'slug' => str($name)->slug().'-'.$parent->id, 'sort_order' => 1, 'is_active' => true,
        ]);
    }
}
