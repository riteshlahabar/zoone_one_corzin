<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\DeleteCategoryAction;
use App\Exceptions\DeleteBlockedException;
use App\Models\Category;
use App\Models\Place;
use App\Places\NearbyEntry;
use App\Places\NearbyListing;
use App\Support\CustomerLocation;
use Database\Seeders\PincodeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Modules\Admin\Place\Livewire\PlaceForm;
use Modules\Admin\Place\Livewire\PlaceList;
use Modules\Customer\Place\Livewire\NearbyPlaces;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * Nearby places are filed under the marketplace categories and their
 * subcategories: in the admin form and import, on the /places tabs, and in
 * the guard against deleting a category in use.
 *
 *   php artisan test --filter=NearbyPlaceCategoriesSmokeTest
 */
final class NearbyPlaceCategoriesSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    private const PINCODE = '411001';

    private Category $hospitals;

    private Category $dental;

    private Place $clinic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('place-categories');
        $this->seed(PincodeSeeder::class);
        $this->hospitals = $this->category('Hospitals', 'service', null, 5);
        $this->dental = $this->category('Dental', null, $this->hospitals, 1);
        $this->clinic = $this->place('City Clinic', $this->hospitals, $this->dental);
        app(CustomerLocation::class)->set(self::PINCODE);
    }

    public function test_only_categories_with_something_near_have_a_tab_in_category_order(): void
    {
        $this->category('Empty Shelf', 'product', null, 1);

        $names = app(NearbyListing::class)->categories(self::PINCODE)->pluck('name')->all();

        $this->assertSame([$this->marketplaceCategory->name, 'Hospitals'], $names);
        $this->get(route('customer.places'))->assertOk()->assertSee("selectType('hospitals')", false)->assertDontSee('Empty Shelf');
    }

    public function test_a_store_is_listed_under_its_main_and_further_categories(): void
    {
        $this->assertContains('Smoke Kitchen', $this->namesIn($this->marketplaceCategory));
        $this->assertSame(['City Clinic'], $this->namesIn($this->hospitals));

        $this->store->extraCategories()->attach($this->hospitals->id);

        $this->assertEqualsCanonicalizing(['City Clinic', 'Smoke Kitchen'], $this->namesIn($this->hospitals));
    }

    public function test_a_switched_off_category_hides_its_tab_and_its_places(): void
    {
        $this->get(route('customer.place.listed', ['id' => $this->clinic->id]))->assertOk()->assertSeeText('Hospitals · Dental');

        $this->hospitals->update(['is_active' => false]);

        $this->get(route('customer.place.listed', ['id' => $this->clinic->id]))->assertNotFound();
        Livewire::withQueryParams(['type' => 'hospitals'])->test(NearbyPlaces::class)
            ->assertSet('type', 'all')->assertDontSee('City Clinic');
    }

    public function test_unknown_old_and_subcategory_tabs_open_all(): void
    {
        foreach (['petrol', 'dental', 'nonsense'] as $type) {
            Livewire::withQueryParams(['type' => $type])->test(NearbyPlaces::class)->assertSet('type', 'all');
        }

        Livewire::withQueryParams(['type' => 'hospitals'])->test(NearbyPlaces::class)
            ->assertSet('type', 'hospitals')->assertSee('City Clinic')->assertDontSee('Smoke Kitchen');
    }

    public function test_a_category_or_subcategory_with_places_cannot_be_deleted(): void
    {
        foreach ([$this->hospitals, $this->dental] as $category) {
            try {
                app(DeleteCategoryAction::class)->handle($category);
                $this->fail('A category in use was deleted.');
            } catch (DeleteBlockedException $e) {
                $this->assertSame(1, $e->references['nearby places']);
            }
        }
    }

    public function test_the_form_takes_only_a_subcategory_of_the_chosen_category(): void
    {
        $this->actingAs($this->marketplaceAdmin);

        Livewire::test(PlaceForm::class)
            ->call('submit')->assertHasErrors(['form.category_id' => 'required'])
            ->set('form.category_id', (string) $this->marketplaceCategory->id)
            ->set('form.subcategory_id', (string) $this->dental->id)
            ->call('submit')->assertHasErrors('form.subcategory_id')->assertHasNoErrors('form.category_id')
            ->set('form.category_id', (string) $this->hospitals->id)->assertSet('form.subcategory_id', '')
            ->set('form.subcategory_id', (string) $this->dental->id)
            ->call('submit')->assertHasNoErrors(['form.category_id', 'form.subcategory_id']);
    }

    public function test_a_place_in_a_switched_off_category_can_still_be_edited(): void
    {
        $this->actingAs($this->marketplaceAdmin);
        $this->hospitals->update(['is_active' => false]);

        Livewire::test(PlaceForm::class, ['id' => $this->clinic->id])
            ->assertSee('Hospitals (switched off)')
            ->call('submit')->assertHasNoErrors(['form.category_id', 'form.subcategory_id']);

        Livewire::test(PlaceForm::class)->assertDontSee('Hospitals (switched off)')
            ->set('form.category_id', (string) $this->hospitals->id)
            ->call('submit')->assertHasErrors('form.category_id');
    }

    public function test_without_categories_the_form_says_where_to_add_one(): void
    {
        $this->actingAs($this->marketplaceAdmin);
        Category::query()->update(['is_active' => false]);

        Livewire::test(PlaceForm::class)->assertSee('Marketplace Management → Marketplace Categories');
    }

    public function test_the_import_reads_names_and_refuses_unknown_ones(): void
    {
        $this->actingAs($this->marketplaceAdmin);

        $this->import(['category' => 'hospitals', 'subcategory' => 'DENTAL'])->assertSet('importErrors', []);
        $place = Place::query()->where('name', 'Imported Clinic')->sole();
        $this->assertSame([$this->hospitals->id, $this->dental->id], [$place->category_id, $place->subcategory_id]);

        $this->import(['category' => 'Moon Base', 'subcategory' => ''])->assertSee('There is no marketplace category named');
        $this->import(['category' => 'Hospitals', 'subcategory' => 'Biryani'])->assertSee('There is no subcategory of');
    }

    public function test_the_list_filters_and_sorts_by_category(): void
    {
        $this->actingAs($this->marketplaceAdmin);
        $this->place('Corner Shop', $this->marketplaceCategory);

        Livewire::test(PlaceList::class)->call('sortBy', 'category_name')->assertSeeInOrder(['City Clinic', 'Corner Shop'])
            ->set('search', 'dental')->assertSee('City Clinic')->assertDontSee('Corner Shop')
            ->set('search', '')->set('filters.category_id', (string) $this->marketplaceCategory->id)
            ->assertSee('Corner Shop')->assertDontSee('City Clinic');
    }

    /** @return list<string> */
    private function namesIn(Category $category): array
    {
        return app(NearbyListing::class)->near(self::PINCODE, (int) $category->id)->map(fn (NearbyEntry $e): string => $e->name)->all();
    }

    private function category(string $name, ?string $businessType, ?Category $parent, int $order): Category
    {
        return Category::query()->create(['name' => $name, 'slug' => str($name)->slug()->value(), 'business_type' => $businessType,
            'parent_id' => $parent?->id, 'sort_order' => $order, 'is_active' => true]);
    }

    private function place(string $name, Category $category, ?Category $subcategory = null): Place
    {
        $place = new Place(['name' => $name, 'category_id' => $category->id, 'subcategory_id' => $subcategory?->id, ...$this->address(), 'is_active' => true]);
        $place->forceFill(['image_path' => 'places/'.str_repeat('a', 40).'.jpg'])->save();

        return $place;
    }

    /** @return array<string, string> */
    private function address(): array
    {
        return ['address_line' => '12 Station Road', 'area' => 'Camp', 'city' => 'Pune', 'district' => 'Pune', 'state' => 'Maharashtra',
            'pincode' => self::PINCODE, 'lat' => '18.5204', 'lng' => '73.8567'];
    }

    /** @param  array<string, string>  $categories */
    private function import(array $categories): \Livewire\Features\SupportTesting\Testable
    {
        $optional = array_fill_keys(['short_description', 'about', 'price_range', 'facilities', 'phone', 'email', 'whatsapp', 'landmark', 'is_active',
            'monday_hours', 'tuesday_hours', 'wednesday_hours', 'thursday_hours', 'friday_hours', 'saturday_hours', 'sunday_hours'], '');
        $row = [...$categories, 'name' => 'Imported Clinic', ...$this->address(), ...$optional];
        $csv = implode(',', array_keys($row))."\n".implode(',', $row)."\n";

        return Livewire::test(PlaceList::class)->call('openImport')
            ->set('importFile', UploadedFile::fake()->createWithContent('places.csv', $csv))->call('import');
    }
}
