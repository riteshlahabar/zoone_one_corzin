<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\GstRate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Admin\Category\CategoryLevel;
use Modules\Admin\Category\Livewire\CategoryForm;
use Modules\Admin\Category\Livewire\CategoryList;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Smoke\Concerns\ReadsAnExport;
use Tests\TestCase;

/**
 * Marketplace Categories and Subcategories are two screens: the first never
 * mentions a parent, the second always needs a marketplace category.
 */
final class AdminCategoryLevelsSmokeTest extends TestCase
{
    use ReadsAnExport;
    use RefreshDatabase;

    private Category $root;

    private Category $child;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::query()->create([
            'name' => 'Levels Admin', 'email' => 'levels-admin@zooneone.test', 'password' => 'password',
            'role' => UserRole::Admin, 'is_active' => true,
        ]));
        $this->root = Category::query()->create(['business_type' => 'food', 'name' => 'Grocery', 'slug' => 'grocery', 'sort_order' => 1200]);
        $this->child = Category::query()->create(['parent_id' => $this->root->id, 'name' => 'Tea Leaves', 'slug' => 'tea-leaves', 'sort_order' => 3, 'is_active' => false]);
    }

    public function test_each_list_shows_only_its_own_level(): void
    {
        $page = $this->get(route('admin.category.index'))->assertOk()
            ->assertSee('Grocery')->assertDontSee('Tea Leaves')->assertSee('New category')
            ->assertDontSee('New category or subcategory')->assertDontSee('filters.parent_id')->assertDontSee('filters.level');
        $this->assertStringNotContainsStringIgnoringCase('parent category', (string) $page->getContent());
        $this->assertActiveMenu('Marketplace Categories', (string) $page->getContent());

        $page = $this->get(route('admin.subcategory.index'))->assertOk()
            ->assertSee('Tea Leaves')->assertSee('New subcategory')->assertSee('filters.parent_id')
            ->assertSee(route('admin.subcategory.create'))->assertDontSee('filters.level');
        $this->assertStringNotContainsStringIgnoringCase('parent category', (string) $page->getContent());
        $this->assertActiveMenu('Subcategories', (string) $page->getContent());

        // The business type filter reads the marketplace category's type.
        $this->subcategories()->set('filters.business_type', 'food')->assertSee('Tea Leaves')
            ->set('filters.business_type', 'service')->assertDontSee('Tea Leaves');
    }

    public function test_each_form_asks_only_for_its_own_field(): void
    {
        foreach ([['admin.category.create', [], 'New category'], ['admin.category.edit', ['id' => $this->root->id], 'Edit category']] as [$route, $params, $title]) {
            $this->get(route($route, $params))->assertOk()->assertSee($title)
                ->assertSee('form.business_type')->assertSee('form.default_gst_rate_id')->assertDontSee('form.parent_id');
        }

        foreach ([['admin.subcategory.create', [], 'New subcategory'], ['admin.subcategory.edit', ['id' => $this->child->id], 'Edit subcategory']] as [$route, $params, $title]) {
            $page = $this->get(route($route, $params))->assertOk()->assertSee($title)
                ->assertSee('form.parent_id')->assertDontSee('form.business_type')
                ->assertDontSee('default_gst_rate_id')->assertDontSee('Default GST rate');
            $this->assertMatchesRegularExpression('/Marketplace category\s*(<!--.*?-->\s*)*<span class="text-danger/', (string) $page->getContent());
            $this->assertActiveMenu('Subcategories', (string) $page->getContent());
        }
    }

    public function test_a_record_opened_at_the_other_level_goes_to_its_own_page(): void
    {
        $this->get(route('admin.category.edit', ['id' => $this->child->id]))
            ->assertRedirect(route('admin.subcategory.edit', ['id' => $this->child->id]));
        $this->get(route('admin.subcategory.edit', ['id' => $this->root->id]))
            ->assertRedirect(route('admin.category.edit', ['id' => $this->root->id]));
        $this->get(route('admin.subcategory.edit', ['id' => 99999]))->assertNotFound();
    }

    public function test_saving_returns_to_the_matching_list(): void
    {
        $this->newSubcategory()->set('form.name', 'Rice')->call('submit')
            ->assertHasErrors(['form.parent_id' => 'required'])
            ->assertSee('Choose the marketplace category this subcategory belongs to.')
            ->assertDispatched('crud-focus-invalid', field: 'parent_id')
            ->set('form.parent_id', (string) $this->root->id)->call('submit')
            ->assertHasNoErrors()->assertRedirect(route('admin.subcategory.index'));
        $this->assertSame($this->root->id, (int) Category::query()->where('slug', 'rice')->sole()->parent_id);

        Livewire::test(CategoryForm::class, ['id' => $this->root->id])->call('submit')
            ->assertHasNoErrors()->assertRedirect(route('admin.category.index'));
    }

    public function test_a_tampered_form_cannot_change_the_level(): void
    {
        $other = Category::query()->create(['business_type' => 'product', 'name' => 'Toys', 'slug' => 'toys', 'sort_order' => 0]);

        // A marketplace category is never given a parent, new or existing.
        Livewire::test(CategoryForm::class)->set('form.name', 'Sneaky')->set('form.business_type', 'food')
            ->set('form.parent_id', (string) $this->root->id)->call('submit')->assertHasErrors(['form.parent_id' => 'prohibited']);
        Livewire::test(CategoryForm::class, ['id' => $other->id])
            ->set('form.parent_id', (string) $this->root->id)->call('submit')->assertHasErrors(['form.parent_id' => 'prohibited']);
        $this->assertNull($other->refresh()->parent_id);

        // A subcategory is never saved without one, or under another subcategory.
        foreach (['' => 'required', (string) $this->child->id => 'exists'] as $value => $rule) {
            Livewire::test(CategoryForm::class, ['id' => $this->child->id])
                ->set('form.parent_id', (string) $value)->call('submit')->assertHasErrors('form.parent_id');
            $this->newSubcategory()->set('form.name', 'Sneaky')
                ->set('form.parent_id', (string) $value)->call('submit')->assertHasErrors(['form.parent_id' => $rule]);
        }
        $this->newSubcategory()->set('form.name', 'Sneaky')->set('form.parent_id', (string) $this->root->id)
            ->set('form.business_type', 'service')->call('submit')->assertHasErrors(['form.business_type' => 'prohibited']);
        $this->assertSame($this->root->id, (int) $this->child->refresh()->parent_id);
        $this->assertFalse(Category::query()->where('name', 'Sneaky')->exists());

        // A level in the URL query is ignored; the route decides.
        $this->get(route('admin.category.create').'?level=subcategory')->assertOk()->assertDontSee('form.parent_id');
        $this->get(route('admin.category.index').'?f[level]=sub')->assertOk()->assertDontSee('Tea Leaves');
    }

    public function test_gst_is_set_on_a_marketplace_category_and_never_on_a_subcategory(): void
    {
        [$old, $new] = GstRate::query()->whereIn('rate_bps', [500, 1800])->orderBy('rate_bps')->pluck('id')->all();
        $this->child->update(['default_gst_rate_id' => $old]);

        Livewire::test(CategoryForm::class, ['id' => $this->root->id])
            ->set('form.default_gst_rate_id', (string) $new)->call('submit')->assertHasNoErrors();
        $this->assertSame($new, (int) $this->root->refresh()->default_gst_rate_id);

        // A plain save, or a crafted empty value, keeps the rate stored earlier.
        $edit = fn (): Testable => Livewire::test(CategoryForm::class, ['id' => $this->child->id])->set('form.name', 'Green Tea');
        $edit()->call('submit')->assertHasNoErrors();
        $edit()->set('form.default_gst_rate_id', '')->call('submit')->assertHasNoErrors();
        $edit()->set('form.default_gst_rate_id', (string) $new)->call('submit')
            ->assertHasErrors(['form.default_gst_rate_id' => 'prohibited']);
        $this->assertSame($old, (int) $this->child->refresh()->default_gst_rate_id);

        $this->newSubcategory()->set('form.name', 'Rice')->set('form.parent_id', (string) $this->root->id)
            ->call('submit')->assertHasNoErrors();
        $this->assertNull(Category::query()->where('slug', 'rice')->sole()->default_gst_rate_id);
    }

    public function test_the_level_and_the_record_are_locked(): void
    {
        foreach ([[CategoryForm::class, 'level', 'subcategory'], [CategoryForm::class, 'categoryId', 1], [CategoryList::class, 'level', 'subcategory']] as [$class, $property, $value]) {
            try {
                Livewire::test($class)->set($property, $value);
                $this->fail("{$class}::{$property} can be changed from the browser.");
            } catch (CannotUpdateLockedPropertyException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_a_row_of_the_other_level_cannot_be_acted_on(): void
    {
        Livewire::test(CategoryList::class)->call('rowAction', 'delete', $this->child->id)->assertSee('That category no longer exists.');
        $this->assertNotNull($this->child->fresh());

        $this->subcategories()->call('rowAction', 'edit', $this->child->id)
            ->assertRedirect(route('admin.subcategory.edit', ['id' => $this->child->id]));
        $this->subcategories()->call('rowAction', 'delete', $this->child->id);
        $this->assertNull($this->child->fresh());
    }

    public function test_both_exports_import_back(): void
    {
        $roots = $this->csvFrom(Livewire::test(CategoryList::class)->call('export', 'csv'));
        $subs = $this->csvFrom($this->subcategories()->call('export', 'csv'));
        $this->assertStringNotContainsString('parent', $roots);
        $this->assertStringContainsString('"Marketplace category"', $subs);
        $this->assertStringContainsString('"Marketplace category slug"', $subs);
        $this->assertDoesNotMatchRegularExpression('/_|parent/i', (string) strtok($subs, "\n"));
        $before = $this->rows();

        $this->child->delete();
        $this->root->delete();
        $this->import(Livewire::test(CategoryList::class), $roots);
        $this->import($this->subcategories(), $subs);

        $this->assertSame($before, $this->rows());
    }

    public function test_a_subcategory_row_never_becomes_a_marketplace_category(): void
    {
        $this->import(Livewire::test(CategoryList::class), "business_type,Marketplace category,name,slug,sort_order,is_active\n"
            ."product,,Fruits,ignored-slug,1,yes\n,Fruits,Fresh Fruits,,2,yes\n");

        // An older file's Slug column is ignored: the slug comes from the name.
        $fruits = Category::query()->where('slug', 'fruits')->sole();
        $this->assertNull($fruits->parent_id);
        $this->assertSame($fruits->id, (int) Category::query()->where('slug', 'fresh-fruits')->sole()->parent_id);

        // Known only by the old slug column, it is refused.
        $this->upload(Livewire::test(CategoryList::class), "business_type,parent_slug,name,sort_order,is_active\nproduct,fruits,Dry Fruits,1,yes\n")
            ->assertSee('This row is a subcategory.');
        $this->assertFalse(Category::query()->where('name', 'Dry Fruits')->exists());
    }

    public function test_the_subcategory_import_takes_the_new_heading_and_the_exports_name(): void
    {
        foreach (['Subcategory' => 'Green Tea', 'Name' => 'Black Tea'] as $heading => $name) {
            $this->import($this->subcategories(), "Marketplace category,{$heading},Sort order,Active\n{$this->root->name},{$name},1,yes\n");
            $this->assertSame($this->root->id, (int) Category::query()->where('name', $name)->sole()->parent_id);
        }

        $this->upload($this->subcategories(), "Marketplace category,Sort order,Active\n{$this->root->name},1,yes\n")
            ->assertSee('The file is missing a "Subcategory" column.');
    }

    public function test_an_import_row_of_the_wrong_shape_is_refused(): void
    {
        $count = Category::query()->count();
        $head = "Marketplace category,Subcategory,Sort order,Active\n";

        $this->upload(Livewire::test(CategoryList::class), "business_type,name,sort_order,is_active\n,No Type,1,yes\n")
            ->assertSee('Every marketplace category needs a business type: product, food or service.');
        $this->upload($this->subcategories(), "{$head},Orphan,1,yes\n")
            ->assertSee('Give the name of the marketplace category this subcategory belongs to.');
        $this->upload($this->subcategories(), "{$head}{$this->root->name},,1,yes\n")->assertSee('Every row needs a subcategory name.');
        // A subcategory's name is not a marketplace category; the good row before it is not saved either.
        $this->upload($this->subcategories(), "{$head}{$this->root->name},Good Row,1,yes\n{$this->child->name},Third Level,1,yes\n")
            ->assertSee('No marketplace category is named');

        $this->assertSame($count, Category::query()->count());
    }

    public function test_the_samples_have_no_slug_and_import_back(): void
    {
        $roots = Livewire::test(CategoryList::class)->call('downloadImportSample')->effects['download'];
        $this->assertSame(['Business type', 'Name', 'Sort order', 'Active'], $this->headings($roots));

        $sample = $this->subcategories()->call('downloadImportSample')->effects['download'];
        $this->assertStringStartsWith('subcategories-', $sample['name']);
        $this->assertSame(['Marketplace category', 'Subcategory', 'Sort order', 'Active'], $this->headings($sample));

        $this->import($this->subcategories(), (string) base64_decode($sample['content'], true), 'sample.xlsx');
        $this->assertSame(3, Category::query()->where('parent_id', $this->root->id)->count());
    }

    /** @param  array<string, string>  $download  @return list<string> */
    private function headings(array $download): array
    {
        $file = UploadedFile::fake()->createWithContent('sample.xlsx', (string) base64_decode($download['content'], true));

        return IOFactory::load($file->getRealPath())->getSheet(0)->toArray()[0];
    }

    private function subcategories(): Testable
    {
        return Livewire::test(CategoryList::class, ['level' => CategoryLevel::Subcategory]);
    }

    private function newSubcategory(): Testable
    {
        return Livewire::test(CategoryForm::class, ['level' => CategoryLevel::Subcategory]);
    }

    private function upload(Testable $list, string $content, string $name = 'file.csv'): Testable
    {
        return $list->call('openImport')->set('importFile', UploadedFile::fake()->createWithContent($name, $content))->call('import');
    }

    private function import(Testable $list, string $content, string $name = 'file.csv'): void
    {
        $screen = $this->upload($list, $content, $name)->assertHasNoErrors();
        $this->assertSame([], $screen->get('importErrors'));
        $this->assertFalse($screen->get('showImport'), json_encode($screen->get('notice')) ?: '');
    }

    /** @return list<array<int, mixed>> Everything an import carries. */
    private function rows(): array
    {
        return Category::query()->with('parent')->orderBy('slug')->get()->map(fn (Category $c): array => [
            $c->name, $c->slug, $c->parent?->slug, $c->business_type?->value, $c->sort_order, $c->is_active,
        ])->all();
    }

    private function assertActiveMenu(string $label, string $html): void
    {
        preg_match_all('/<a class="sidebar-link[^>]*data-zo-active.*?<span>(.*?)<\/span>/s', $html, $found);
        $this->assertSame([$label], $found[1]);
    }
}
