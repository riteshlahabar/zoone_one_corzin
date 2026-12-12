<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Category\Livewire\CategoryForm;
use Tests\TestCase;

/**
 * The admin side of the two-level taxonomy (decision #49): a marketplace
 * category carries its business type (Product, Food or Service), a
 * subcategory inherits it, and a type in use cannot change.
 */
final class AdminTaxonomyFormsSmokeTest extends TestCase
{
    use RefreshDatabase;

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
    }

    public function test_category_form_has_a_business_type_and_parent_but_no_slug_field(): void
    {
        $this->get(route('admin.category.create'))
            ->assertOk()
            ->assertSee('Business type')
            ->assertSee('Parent category')
            ->assertDontSee('Super category')
            ->assertDontSee('Leave blank to generate it from the name.');
    }

    public function test_a_marketplace_category_name_is_unique_and_keeps_its_business_type(): void
    {
        Livewire::test(CategoryForm::class)
            ->set('form.business_type', 'food')
            ->set('form.name', 'Hair Care')
            ->set('form.sort_order', '0')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.category.index'));

        Livewire::test(CategoryForm::class)
            ->set('form.business_type', 'product')
            ->set('form.name', 'Hair Care')
            ->set('form.sort_order', '0')
            ->call('submit')
            ->assertHasErrors(['form.name'])
            ->assertSee('A marketplace category with this name already exists.');

        $this->assertSame('food', Category::query()->where('slug', 'hair-care')->sole()->business_type->value);
    }

    public function test_category_required_fields_focus_the_first_one(): void
    {
        Livewire::test(CategoryForm::class)
            ->set('form.name', '')
            ->set('form.sort_order', '')
            ->call('submit')
            ->assertHasErrors(['form.name' => 'required', 'form.sort_order' => 'required'])
            ->assertSee('Give this category a name.');

        Livewire::test(CategoryForm::class)
            ->set('form.name', 'No Type')
            ->set('form.sort_order', '0')
            ->call('submit')
            ->assertHasErrors(['form.business_type' => 'required_without'])
            ->assertSee('Choose Product, Food or Service for this marketplace category.');
    }

    public function test_a_subcategory_inherits_and_a_type_in_use_cannot_change(): void
    {
        $root = Category::query()->create(['business_type' => 'service', 'name' => 'Home', 'slug' => 'home', 'sort_order' => 0]);
        $child = Category::query()->create(['parent_id' => $root->id, 'name' => 'Cleaning', 'slug' => 'cleaning-old', 'sort_order' => 0]);

        Livewire::test(CategoryForm::class, ['id' => $child->id])
            ->set('form.sort_order', '4')
            ->call('submit')
            ->assertHasNoErrors();

        $child->refresh();
        $this->assertSame($root->id, (int) $child->parent_id);
        $this->assertSame('cleaning-old', $child->slug);
        $this->assertNull($child->business_type, 'A subcategory stores no type of its own.');
        $this->assertSame('service', $child->businessType()?->value);

        Livewire::test(CategoryForm::class, ['id' => $root->id])
            ->set('form.business_type', 'product')
            ->call('submit')
            ->assertHasErrors(['form.business_type']);
        $this->assertSame('service', $root->refresh()->business_type->value);
    }
}
