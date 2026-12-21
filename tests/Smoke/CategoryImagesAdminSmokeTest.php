<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\BusinessType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Modules\Admin\Category\CategoryLevel;
use Modules\Admin\Category\Livewire\CategoryForm;
use Modules\Admin\Category\Livewire\CategoryList;
use Tests\Smoke\Concerns\ReadsAnExport;
use Tests\TestCase;

/**
 * Admin side of marketplace category images (a subcategory has none): upload validation,
 * storage under random names, replace and remove deleting the old file,
 * the list thumbnail + export column, no icon field, admin-only access.
 */
final class CategoryImagesAdminSmokeTest extends TestCase
{
    use ReadsAnExport;
    use RefreshDatabase;

    private User $admin;

    private Category $product;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);
        $this->admin = $this->makeUser(UserRole::Admin, 'images-admin');
        $this->actingAs($this->admin);
        $this->product = Category::query()->create([
            'business_type' => BusinessType::Product->value, 'name' => 'Grocery', 'slug' => 'grocery', 'sort_order' => 0,
        ]);
    }

    public function test_forms_show_an_image_field_and_no_icon_field(): void
    {
        $this->get(route('admin.category.create'))->assertOk()
            ->assertSee('Image')->assertSee('800 × 800 px')->assertDontSee('Optional sprite id.');
        $this->get(route('admin.category.edit', ['id' => $this->product->id]))->assertOk()
            ->assertSee('800 × 800 px')->assertDontSee('Optional sprite id.');
    }

    public function test_upload_is_validated_by_type_real_mime_and_size(): void
    {
        $cases = [
            UploadedFile::fake()->create('anim.gif', 5, 'image/gif'),
            UploadedFile::fake()->createWithContent('fake.jpg', '%PDF-1.4 not an image'),
            UploadedFile::fake()->image('huge.png', 800, 800)->size(10500),
        ];

        foreach ($cases as $file) {
            Livewire::test(CategoryForm::class)
                ->set('form.business_type', 'product')
                ->set('form.name', 'Fruits')
                ->set('form.sort_order', '0')
                ->set('image', $file)
                ->call('submit')
                ->assertHasErrors('image')
                ->assertDispatched('crud-focus-invalid', field: 'image');
        }

        $this->assertSame(1, Category::query()->count(), 'Only the setUp category exists.');
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_create_stores_a_random_name_under_categories(): void
    {
        Livewire::test(CategoryForm::class)
            ->set('form.business_type', 'product')
            ->set('form.name', 'Fruits')
            ->set('form.sort_order', '0')
            ->set('image', UploadedFile::fake()->image('my fruits.png', 800, 800))
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.category.index'));

        $path = (string) Category::query()->where('name', 'Fruits')->value('image_path');
        $this->assertMatchesRegularExpression('#^categories/[A-Za-z0-9]{40}\.png$#', $path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_replace_deletes_the_old_file_and_remove_clears_the_image(): void
    {
        $form = fn () => Livewire::test(CategoryForm::class, ['id' => $this->product->id]);

        $form()->assertSeeHtml('<span data-upload-label>Upload</span>')
            ->set('image', UploadedFile::fake()->image('a.jpg', 800, 800))->call('submit')->assertHasNoErrors();
        $first = (string) $this->product->refresh()->image_path;
        $this->assertStringStartsWith('categories/', $first);
        Storage::disk('public')->assertExists($first);

        $form()->set('image', UploadedFile::fake()->image('b.webp', 800, 800))->call('submit')->assertHasNoErrors();
        $second = (string) $this->product->refresh()->image_path;
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);

        // A plain save keeps the image; Replace and Remove are offered.
        $form()->assertSeeHtml('<span data-upload-label>Replace</span>')
            ->assertDontSeeHtml('<span data-upload-label>Upload</span>')
            ->assertSee('Remove image')
            ->call('submit')->assertHasNoErrors();
        $this->assertSame($second, $this->product->refresh()->image_path);
        Storage::disk('public')->assertExists($second);

        // Remove clears the column and deletes the file on save (rule 5).
        $form()->set('removeImage', true)->call('submit')->assertHasNoErrors();
        $this->assertNull($this->product->refresh()->image_path);
        Storage::disk('public')->assertMissing($second);
    }

    public function test_saving_without_a_file_keeps_the_image(): void
    {
        $category = Category::query()->create([
            'business_type' => 'product', 'name' => 'Tea', 'slug' => 'tea',
            'image_path' => 'categories/abc123.png', 'sort_order' => 0,
        ]);

        Livewire::test(CategoryForm::class, ['id' => $category->id])
            ->set('form.name', 'Green Tea')->call('submit')->assertHasNoErrors();

        $this->assertSame('categories/abc123.png', $category->refresh()->image_path);
    }

    public function test_a_foreign_path_in_the_column_is_never_deleted(): void
    {
        Storage::disk('public')->put('products/1/keep.png', 'x');
        $category = Category::query()->create([
            'business_type' => 'product', 'name' => 'Odd', 'slug' => 'odd',
            'image_path' => 'products/1/keep.png', 'sort_order' => 0,
        ]);

        Livewire::test(CategoryForm::class, ['id' => $category->id])
            ->set('image', UploadedFile::fake()->image('n.png', 100, 100))->call('submit')->assertHasNoErrors();

        Storage::disk('public')->assertExists('products/1/keep.png');
    }

    public function test_current_image_cannot_be_tampered_from_the_browser(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(CategoryForm::class)->set('currentImage', '../.env');
    }

    public function test_list_shows_a_thumbnail_and_export_carries_the_path(): void
    {
        Category::query()->create([
            'business_type' => 'product', 'name' => 'Rice', 'slug' => 'rice',
            'image_path' => 'categories/Rice01.jpg', 'sort_order' => 0,
        ]);

        Livewire::test(CategoryList::class)->assertSeeHtml('/uploads/categories/Rice01.jpg');

        $csv = $this->csvFrom(Livewire::test(CategoryList::class)->call('export', 'csv'));
        $this->assertStringContainsString('Image path', $csv);
        $this->assertStringContainsString('categories/Rice01.jpg', $csv);
    }

    public function test_a_subcategory_form_has_no_image_and_leaves_a_stored_one_alone(): void
    {
        $tea = $this->subcategoryWithImage();

        foreach ([route('admin.subcategory.create'), route('admin.subcategory.edit', ['id' => $tea->id])] as $url) {
            $this->get($url)->assertOk()->assertDontSee('800 × 800 px')->assertDontSee('data-upload-label', false)
                ->assertDontSee('Remove image')->assertDontSee('Tea01.png');
        }

        // A plain save, then one with a crafted "remove image".
        $form = fn () => Livewire::test(CategoryForm::class, ['id' => $tea->id]);
        $form()->set('form.name', 'Green Tea')->call('submit')->assertHasNoErrors()->assertRedirect(route('admin.subcategory.index'));
        $form()->set('removeImage', true)->call('submit')->assertHasNoErrors();

        // A crafted upload is refused at both ends.
        $form()->call('_startUpload', 'image', [['name' => 'a.png', 'size' => 10, 'type' => 'image/png']], false)->assertForbidden();
        $form()->call('_finishUpload', 'image', [TemporaryUploadedFile::signPath('a.png')], false)->assertForbidden();

        $this->assertSame('Green Tea', $tea->refresh()->name);
        $this->assertSame('categories/Tea01.png', $tea->image_path);
        Storage::disk('public')->assertExists('categories/Tea01.png');

        Livewire::test(CategoryForm::class, ['level' => CategoryLevel::Subcategory])
            ->set('form.parent_id', (string) $this->product->id)->set('form.name', 'Rice')
            ->call('submit')->assertHasNoErrors();
        $this->assertNull(Category::query()->where('name', 'Rice')->sole()->image_path);
    }

    public function test_the_subcategory_list_and_export_have_no_image(): void
    {
        $this->subcategoryWithImage();
        $list = fn () => Livewire::test(CategoryList::class, ['level' => CategoryLevel::Subcategory]);

        $list()->assertSee('Tea')->assertDontSeeHtml('Tea01.png');
        $csv = $this->csvFrom($list()->call('export', 'csv'));
        $this->assertStringContainsString('Tea', $csv);
        $this->assertStringNotContainsString('Image', $csv);
        $this->assertStringNotContainsString('Tea01.png', $csv);
    }

    /** One from before subcategories lost their image field. */
    private function subcategoryWithImage(): Category
    {
        Storage::disk('public')->put('categories/Tea01.png', 'x');

        return Category::query()->create([
            'parent_id' => $this->product->id, 'name' => 'Tea', 'slug' => 'tea',
            'image_path' => 'categories/Tea01.png', 'sort_order' => 0,
        ]);
    }

    public function test_non_admins_are_refused(): void
    {
        foreach ([UserRole::Seller, UserRole::Customer] as $role) {
            $this->actingAs($this->makeUser($role, 'images-'.$role->value))
                ->get(route('admin.category.create'))->assertForbidden();
            $this->get(route('admin.subcategory.index'))->assertForbidden();
            $this->get(route('admin.subcategory.create'))->assertForbidden();
            $this->get(route('admin.category.edit', ['id' => $this->product->id]))->assertForbidden();
        }

        auth()->logout();
        $this->get(route('admin.category.create'))->assertRedirect(route('admin.login'));
    }

    private function makeUser(UserRole $role, string $prefix): User
    {
        return User::query()->create([
            'name' => ucfirst($role->value).' User',
            'email' => $prefix.'@zooneone.test',
            'password' => 'password',
            'role' => $role,
            'is_active' => true,
        ]);
    }
}
