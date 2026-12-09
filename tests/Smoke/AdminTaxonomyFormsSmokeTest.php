<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\DeliveryType;
use App\Enums\DisplayMode;
use App\Enums\SuperCategoryType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\SuperCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Category\Livewire\CategoryForm;
use Modules\Admin\SuperCategory\Livewire\SuperCategoryForm;
use Modules\Admin\SuperCategory\Livewire\SuperCategoryList;
use Tests\TestCase;

/**
 * The admin side of the three-type taxonomy: super-category form (Type, no
 * Behaviour, no Slug), its list (Type column/filter), the category form
 * (super category first, no Parent, no Slug) and the settings table.
 */
final class AdminTaxonomyFormsSmokeTest extends TestCase
{
    use RefreshDatabase;

    private SuperCategory $product;

    private SuperCategory $services;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::query()->create([
            'name' => 'Taxonomy Admin',
            'email' => 'taxonomy-admin@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]));

        $this->product = SuperCategory::forType(SuperCategoryType::Product);
        $this->services = SuperCategory::forType(SuperCategoryType::Service);
    }

    public function test_super_category_form_shows_type_and_hides_behaviour_and_slug(): void
    {
        $this->get(route('admin.super-category.edit', ['id' => $this->product->id]))
            ->assertOk()
            ->assertSee('Type')
            ->assertSee('Accent colour')
            ->assertDontSee('Display mode')
            ->assertDontSee('Delivery type')
            ->assertDontSee('Handler key')
            ->assertDontSee('Minimum order')
            ->assertDontSee('Default commission slab')
            ->assertDontSee('Requires prescription');

        $form = Livewire::test(SuperCategoryForm::class, ['id' => $this->product->id])
            ->assertSet('form.type', 'product')
            ->get('form');

        $this->assertArrayNotHasKey('slug', $form);
        $this->assertArrayNotHasKey('display_mode', $form);
    }

    public function test_editing_keeps_behaviour_columns_and_follows_the_name_for_slug(): void
    {
        $this->product->update([
            'display_mode' => DisplayMode::SellerFirst->value,
            'delivery_type' => DeliveryType::Seller->value,
            'min_order_paise' => 14950,
            'handler_key' => 'custom',
        ]);

        Livewire::test(SuperCategoryForm::class, ['id' => $this->product->id])
            ->set('form.name', 'Shop Goods')
            ->set('form.icon', 'widget')
            ->set('form.accent_colour', '#112233')
            ->set('form.sort_order', '5')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.super-category.index'));

        $fresh = $this->product->refresh();
        $this->assertSame('Shop Goods', $fresh->name);
        $this->assertSame('shop-goods', $fresh->slug);
        $this->assertSame('#112233', $fresh->accent_colour);
        $this->assertSame(DisplayMode::SellerFirst, $fresh->display_mode);
        $this->assertSame(DeliveryType::Seller, $fresh->delivery_type);
        $this->assertSame(14950, $fresh->min_order_paise);
        $this->assertSame('custom', $fresh->handler_key);
    }

    public function test_a_type_can_exist_only_once(): void
    {
        Livewire::test(SuperCategoryForm::class, ['id' => $this->services->id])
            ->set('form.type', 'product')
            ->call('submit')
            ->assertHasErrors(['form.type' => 'unique'])
            ->assertSee('A super category of this type already exists.')
            ->assertDispatched('crud-focus-invalid', field: 'type');

        $this->assertSame(SuperCategoryType::Service, $this->services->refresh()->type);
    }

    public function test_creating_a_freed_type_uses_db_defaults_for_behaviour(): void
    {
        SuperCategory::forType(SuperCategoryType::Both)->delete();

        Livewire::test(SuperCategoryForm::class)
            ->set('form.type', 'both')
            ->set('form.name', 'Product')
            ->set('form.icon', 'charts')
            ->set('form.accent_colour', '#7366ff')
            ->set('form.sort_order', '3')
            ->call('submit')
            ->assertHasNoErrors();

        $both = SuperCategory::forType(SuperCategoryType::Both);
        // "product" is taken by the Product row, so the slug is suffixed.
        $this->assertSame('product-2', $both->slug);
        $this->assertSame(DisplayMode::ItemFirst, $both->refresh()->display_mode);
        $this->assertSame(DeliveryType::Both, $both->delivery_type);
    }

    public function test_super_category_required_fields_have_their_own_messages(): void
    {
        Livewire::test(SuperCategoryForm::class, ['id' => $this->product->id])
            ->set('form.type', '')
            ->set('form.name', '')
            ->set('form.icon', '')
            ->set('form.accent_colour', 'red')
            ->set('form.sort_order', '')
            ->call('submit')
            ->assertHasErrors(['form.type', 'form.name', 'form.icon', 'form.accent_colour', 'form.sort_order'])
            ->assertSee('Choose whether this is Product, Services or Both.')
            ->assertSee('Use a six-digit hex colour')
            ->assertDispatched('crud-focus-invalid', field: 'type');
    }

    public function test_super_category_list_shows_and_filters_by_type(): void
    {
        $this->get(route('admin.super-category.index'))
            ->assertOk()
            ->assertSee('Type')
            ->assertDontSee('Display mode');

        Livewire::test(SuperCategoryList::class)
            ->set('filters.type', 'service')
            ->assertSee('Services')
            ->assertDontSee($this->product->slug.'</td>', false);
    }

    public function test_category_form_has_no_parent_or_slug_field(): void
    {
        $this->get(route('admin.category.create'))
            ->assertOk()
            ->assertSee('Super category')
            ->assertDontSee('Parent category')
            ->assertDontSee('Leave blank to generate it from the name.');
    }

    public function test_category_slug_is_unique_within_its_super_category(): void
    {
        foreach ([$this->product, $this->product, $this->services] as $parent) {
            Livewire::test(CategoryForm::class)
                ->set('form.super_category_id', (string) $parent->id)
                ->set('form.name', 'Hair Care')
                ->set('form.sort_order', '0')
                ->call('submit')
                ->assertHasNoErrors()
                ->assertRedirect(route('admin.category.index'));
        }

        $this->assertSame(
            ['hair-care', 'hair-care-2'],
            Category::query()->where('super_category_id', $this->product->id)->orderBy('id')->pluck('slug')->all(),
        );
        $this->assertSame('hair-care', Category::query()->where('super_category_id', $this->services->id)->value('slug'));
        $this->assertSame(0, Category::query()->whereNotNull('parent_id')->count());
    }

    public function test_category_required_fields_focus_super_category_first(): void
    {
        Livewire::test(CategoryForm::class)
            ->set('form.name', '')
            ->set('form.sort_order', '')
            ->call('submit')
            ->assertHasErrors(['form.super_category_id' => 'required', 'form.name' => 'required', 'form.sort_order' => 'required'])
            ->assertSee('Choose Product, Services or Both for this category.')
            ->assertSee('Give this category a name.')
            ->assertDispatched('crud-focus-invalid', field: 'super_category_id');
    }

    public function test_editing_a_sub_category_keeps_its_parent_and_slug(): void
    {
        $root = Category::query()->create([
            'super_category_id' => $this->product->id, 'name' => 'Food', 'slug' => 'food', 'sort_order' => 0,
        ]);
        $child = Category::query()->create([
            'super_category_id' => $this->product->id, 'parent_id' => $root->id,
            'name' => 'Biryani', 'slug' => 'biryani-old', 'sort_order' => 0,
        ]);

        Livewire::test(CategoryForm::class, ['id' => $child->id])
            ->set('form.sort_order', '4')
            ->call('submit')
            ->assertHasNoErrors();

        $child->refresh();
        $this->assertSame($root->id, (int) $child->parent_id);
        $this->assertSame('biryani-old', $child->slug);
        $this->assertSame(4, (int) $child->sort_order);
    }

    public function test_settings_table_shows_the_type(): void
    {
        $this->get(route('admin.setting.index'))
            ->assertOk()
            ->assertSee('Services')
            ->assertDontSee('Display</th>', false);
    }
}
