<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\AttributeInputType;
use App\Enums\BusinessType;
use App\Models\CatalogAttribute;
use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Modules\Seller\Catalog\Livewire\ItemForm;
use Tests\Smoke\Concerns\BuildsASellerCatalog;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\TestCase;

/**
 * Create or Save on the item form goes back to the list (owner, 22/12/2026):
 * the list the seller came from, its search, filters, sort and page kept,
 * with the save's messages shown above it. Never to another site or screen.
 *
 *   php artisan test --filter=SellerItemSaveBackToListSmokeTest
 */
final class SellerItemSaveBackToListSmokeTest extends TestCase
{
    use BuildsASellerCatalog, MakesSubcategories, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);
        $this->buildOrderFixture('save-back');
    }

    /** @param array<string, mixed> $params */
    private function itemForm(array $params = [], ?string $referer = null): mixed
    {
        return Livewire::actingAs($this->owner)
            ->withHeaders($referer === null ? [] : ['Referer' => $referer])
            ->test(ItemForm::class, $params);
    }

    private function newItem(?string $referer = null): mixed
    {
        return $this->itemForm([], $referer)
            ->set('form.category_id', (string) $this->ownCategory($this->category)->id)
            ->set('form.name', 'Paneer tikka')
            ->set('form.unit_quantity', '250')->set('form.selling_unit_id', $this->unitId('g'))
            ->set('form.price_rupees', '180')
            ->set('form.stock_qty', '10');
    }

    /** An approved product with stock, so a save is only what the test changes. */
    private function rice(): Item
    {
        $item = $this->makePublishedItem('Basmati rice');
        $item->forceFill(['stock_qty' => 10])->save();

        return $item->refresh();
    }

    /** Page 2 of a searched, filtered and sorted list. */
    private function filteredList(): string
    {
        return route('seller.item.index', ['q' => 'rice', 'f' => ['status' => 'published'], 'sort' => 'name', 'dir' => 'asc', 'page' => 2]);
    }

    public function test_creating_an_item_goes_to_the_list_with_the_approval_message(): void
    {
        $this->newItem()->call('submit')->assertHasNoErrors()->assertRedirect(route('seller.item.index'));

        $this->actingAs($this->owner)->get(route('seller.item.index'))->assertOk()
            ->assertSee('My catalog')->assertSee('Paneer tikka')
            ->assertSee('Sent to ZooneOne for approval. Customers see "Paneer tikka" once it is approved.');
    }

    public function test_saving_an_edit_goes_back_to_the_same_filtered_page(): void
    {
        $item = $this->rice();
        $list = $this->filteredList();

        $this->itemForm(['id' => $item->id], $list)->assertSet('listAddress', $list)
            ->set('form.name', 'Aged basmati rice')->call('submit')
            ->assertHasNoErrors()->assertRedirect($list);

        $this->actingAs($this->owner)->get($list)->assertOk()
            ->assertSee('Your changes to "Basmati rice" were sent to ZooneOne for approval.');
    }

    public function test_an_edit_opened_without_the_list_goes_to_the_plain_list(): void
    {
        $item = $this->rice();

        $this->itemForm(['id' => $item->id])->assertSet('listAddress', null)
            ->set('form.price_rupees', '210')->call('submit')
            ->assertHasNoErrors()->assertRedirect(route('seller.item.index'));
    }

    /** The open-redirect guard: another site, user part, screen, path or odd character means the plain list. */
    public function test_an_address_of_another_site_or_screen_is_ignored(): void
    {
        $item = $this->rice();
        $list = route('seller.item.index');
        $host = (string) parse_url($list, PHP_URL_HOST);

        foreach ([
            'https://evil.test/seller/items?page=2',
            str_replace("//{$host}", "//{$host}.evil.test", $list).'?page=2',
            str_replace("//{$host}", "//{$host}@evil.test", $list).'?page=2',
            str_replace(['http:', 'https:'], '', $list).'?page=2',
            str_replace('http:', 'https:', $list).'?page=2',
            route('seller.item.stock', ['page' => 2]),
            route('seller.item.edit', ['id' => $item->id]),
            $list.'/../stock?page=2',
            $list."?page=2\r\nX-Evil: 1",
            $list.'\\@evil.test',
            'javascript:alert(1)',
            $list.'?page='.str_repeat('9', 2100),
        ] as $referer) {
            $this->itemForm(['id' => $item->id], $referer)->assertSet('listAddress', null)
                ->call('submit')->assertHasNoErrors()->assertRedirect($list);
        }
    }

    public function test_the_list_address_cannot_be_changed_from_the_browser(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);

        $this->newItem()->set('listAddress', 'https://evil.test/');
    }

    public function test_the_cost_warning_shows_on_the_list(): void
    {
        $this->newItem()->set('form.purchase_rupees', '250')->call('submit')
            ->assertHasNoErrors()->assertRedirect(route('seller.item.index'));

        $this->actingAs($this->owner)->get(route('seller.item.index'))->assertOk()
            ->assertSee('The purchase price of "Paneer tikka" is higher than its selling price.')
            ->assertSee('Sent to ZooneOne for approval.');
    }

    public function test_a_wrong_field_keeps_the_seller_on_the_form(): void
    {
        $this->newItem($this->filteredList())->set('form.name', '')->call('submit')
            ->assertHasErrors(['form.name' => 'required'])->assertNoRedirect()
            ->assertDispatched('crud-focus-invalid', field: 'name');
    }

    /** Variation rows and their photos on Add are all saved before the list opens. */
    public function test_a_variable_item_is_saved_with_its_variation_and_photos_first(): void
    {
        $colour = CatalogAttribute::query()->create([
            'category_id' => $this->ownCategory($this->category)->id, 'name' => 'Colour', 'input_type' => AttributeInputType::Dropdown,
            'is_required' => false, 'is_variation' => true, 'sort_order' => 0,
        ]);
        $black = $colour->options()->create(['value' => 'Black', 'sort_order' => 0]);

        Livewire::actingAs($this->owner)->test(ItemForm::class)
            ->set('form.category_id', (string) $colour->category_id)
            ->set('form.name', 'Phone')->set('form.product_type', 'variable')
            ->call('addVariantRow')
            ->set("newVariants.0.options.{$colour->id}", (string) $black->id)
            ->set('newVariants.0.price_rupees', '100')->set('newVariants.0.stock_qty', '5')
            ->set('variationPhotos.r1', [UploadedFile::fake()->image('41.jpg', 41, 40)])
            ->set('incomingPhotos', [UploadedFile::fake()->image('61.jpg', 61, 40)])
            ->call('submit')->assertHasNoErrors()->assertRedirect(route('seller.item.index'));

        $phone = Item::query()->whereNull('parent_item_id')->where('name', 'Phone')->sole();
        $variation = $phone->variants()->sole();
        $this->assertSame('Black', $variation->unit_label);
        $this->assertNotNull($phone->image_path);
        $this->assertNotNull($variation->image_path);
        Storage::disk('public')->assertExists([(string) $phone->image_path, (string) $variation->image_path]);
    }

    /** Withdrawing a waiting change is not a save: it still reopens the item. */
    public function test_withdrawing_a_change_still_reopens_the_item(): void
    {
        $item = $this->rice();

        $this->itemForm(['id' => $item->id])->set('form.name', 'Old basmati rice')->call('submit')
            ->assertRedirect(route('seller.item.index'));
        $this->itemForm(['id' => $item->id])->call('cancelChange')
            ->assertRedirect(route('seller.item.edit', ['id' => $item->id]));
    }

    public function test_a_dish_goes_back_to_the_food_menu(): void
    {
        $this->marketplaceCategory->forceFill(['business_type' => BusinessType::Food->value])->save();

        $this->newItem()->set('form.stock_qty', '')->set('form.food_type', 'veg')->call('submit')
            ->assertHasNoErrors()->assertRedirect(route('seller.item.index'));

        $this->actingAs($this->owner)->get(route('seller.item.index'))->assertOk()
            ->assertSee('All dishes')->assertSee('Paneer tikka')->assertSee('Sent to ZooneOne for approval.');
    }
}
