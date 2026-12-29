<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\Data\ItemPhotoReplacement;
use App\Actions\Catalog\SaveItemPhotosAction;
use App\Enums\AttributeInputType;
use App\Enums\BusinessType;
use App\Models\CatalogAttribute;
use App\Models\Item;
use App\Models\ItemImage;
use App\Support\ItemPhotoUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Seller\Catalog\Livewire\ItemForm;
use Modules\Seller\Catalog\Livewire\ItemVariants;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\TestCase;

/**
 * Multiple product photos on the seller item form (upload, reorder, cover,
 * replace or remove) and variants entered on the Add item screen, both shown on /i/{id}.
 *
 *   php artisan test --testsuite=Smoke --filter=ItemImagesVariantsSmokeTest
 */
final class ItemImagesVariantsSmokeTest extends TestCase
{
    use BuildsACustomerBasket, RefreshDatabase;
    use MakesSubcategories;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);
        $this->buildBasketFixture('photos');
    }

    private function addForm(string $name = 'Basmati Rice'): mixed
    {
        return Livewire::actingAs($this->owner)->test(ItemForm::class)
            ->set('form.category_id', (string) $this->ownCategory($this->category)->id)
            ->set('form.name', $name)
            ->set('form.unit_quantity', '1')->set('form.selling_unit_id', $this->unitId('kg'))
            ->set('form.price_rupees', '120')
            ->set('form.stock_qty', '20');
    }

    private function jpg(string $name): UploadedFile
    {
        return UploadedFile::fake()->image($name, 40, 40);
    }

    /** @return list<string> cover first */
    private function pathsOf(Item $item): array
    {
        return [$item->image_path, ...ItemImage::query()->where('item_id', $item->id)->orderBy('position')->pluck('path')->all()];
    }

    public function test_each_file_is_validated_for_type_size_and_count(): void
    {
        $bigJpeg = UploadedFile::fake()->createWithContent('huge.jpg', "\xFF\xD8\xFF\xE0".str_repeat("\0", 10300 * 1024));

        $form = $this->addForm()
            ->set('incomingPhotos', [$this->jpg('ok.jpg'), UploadedFile::fake()->create('anim.gif', 5, 'image/gif'), $bigJpeg])
            ->assertHasErrors('incomingPhotos')
            ->assertSee('"anim.gif" must be a JPG, PNG or WEBP image.')
            ->assertSee('"huge.jpg" is larger than 10 MB.')
            ->assertDispatched('crud-focus-invalid', field: 'incomingPhotos');

        $this->assertCount(1, $form->get('photoOrder'), 'Only the valid file is kept.');

        $form->set('incomingPhotos', array_map(fn (int $i) => $this->jpg("p{$i}.jpg"), range(1, 8)))
            ->assertSee('at most 8 photos');

        $this->assertCount(SaveItemPhotosAction::MAX, $form->get('photoOrder'));
    }

    public function test_photos_save_in_the_chosen_order_with_the_chosen_cover(): void
    {
        $form = $this->addForm()->set('incomingPhotos', array_map(fn (int $width) => UploadedFile::fake()->image("{$width}.jpg", $width, 40), [41, 42, 43]));
        [$a, $b, $c] = $form->get('photoOrder');

        $form->call('makeCover', $c)        // c, a, b
            ->call('movePhoto', $b, -1)      // c, b, a
            ->call('submit')
            ->assertHasNoErrors();

        $item = Item::query()->where('name', 'Basmati Rice')->firstOrFail();
        $paths = $this->pathsOf($item);

        $this->assertCount(3, $paths);
        foreach ($paths as $path) {
            $this->assertTrue(ItemPhotoUrl::isStored($path, (int) $this->store->id), "{$path} is in the store folder");
            $this->assertStringStartsWith('products/'.$this->store->id.'/', $path, 'Product photos go to public/uploads/products/{store}/.');
            Storage::disk('public')->assertExists($path);
        }

        $widths = array_map(fn (string $path) => getimagesize(Storage::disk('public')->path($path))[0], $paths);
        $this->assertSame([43, 42, 41], $widths, 'The chosen cover is items.image_path.');
    }

    public function test_replace_swaps_a_saved_photo_and_remove_deletes_it(): void
    {
        // No photo yet: the button reads Upload and there is no Replace.
        $this->addForm()->assertSeeHtml('<span data-upload-label>Upload</span>')
            ->assertDontSeeHtml('<span data-upload-label>Replace</span>');

        $this->addForm()->set('incomingPhotos', [$this->jpg('a.jpg'), $this->jpg('b.jpg')])->call('submit');
        $item = Item::query()->where('name', 'Basmati Rice')->firstOrFail();
        [$cover, $second] = $this->pathsOf($item);

        // Each saved tile offers Replace and Remove (rule 5).
        $edit = Livewire::actingAs($this->owner)->test(ItemForm::class, ['id' => $item->id])
            ->assertSeeHtml('<span data-upload-label>Replace</span>')
            ->assertSee('removePhoto', false);
        [$coverToken] = $edit->get('photoOrder');

        $edit->set('replacementPhotos.'.$coverToken, $this->jpg('new.jpg'))->assertHasNoErrors()
            ->call('submit')->assertHasNoErrors();

        [$newCover, $kept] = $this->pathsOf($item->refresh());
        Storage::disk('public')->assertMissing($cover);
        Storage::disk('public')->assertExists($newCover);
        $this->assertNotSame($cover, $newCover, 'The replacement keeps the cover spot.');
        $this->assertTrue(ItemPhotoUrl::isStored($newCover, (int) $this->store->id));
        $this->assertSame($second, $kept);

        // A bad replacement file names itself on its tile and changes nothing.
        $edit = Livewire::actingAs($this->owner)->test(ItemForm::class, ['id' => $item->id]);
        $edit->set('replacementPhotos.'.$edit->get('photoOrder')[1], UploadedFile::fake()->create('x.gif', 5, 'image/gif'))
            ->assertHasErrors('newPhotos.'.$edit->get('photoOrder')[1]);

        // A plain save with no photo change keeps both.
        Livewire::actingAs($this->owner)->test(ItemForm::class, ['id' => $item->id])->call('submit');
        $this->assertSame([$newCover, $second], $this->pathsOf($item->refresh()));

        // Remove on a saved tile deletes that photo's file on save; the rest stay.
        $edit = Livewire::actingAs($this->owner)->test(ItemForm::class, ['id' => $item->id]);
        $edit->call('removePhoto', $edit->get('photoOrder')[0])->call('submit')->assertHasNoErrors();
        $this->assertSame([$second], $this->pathsOf($item->refresh()));
        Storage::disk('public')->assertMissing($newCover);
        Storage::disk('public')->assertExists($second);
    }

    /** IDOR: another store cannot open the item, and paths from a browser are never trusted. */
    public function test_another_store_cannot_touch_these_photos(): void
    {
        $this->addForm()->set('incomingPhotos', [$this->jpg('a.jpg')])->call('submit');
        $item = Item::query()->where('name', 'Basmati Rice')->firstOrFail();
        $mine = $item->image_path;

        // The rival's item, with its own stored photo, is a 404 to this seller.
        $rival = $this->makeRivalStore('photos');
        $rivalItem = $this->makeRivalItem($rival);
        $rivalPhoto = 'products/'.$rival->id.'/rivalphoto.jpg';
        Storage::disk('public')->put($rivalPhoto, 'x');
        $rivalItem->forceFill(['image_path' => $rivalPhoto])->save();

        $this->actingAs($this->owner)->get(route('seller.item.edit', ['id' => $rivalItem->id]))->assertNotFound();
        Livewire::actingAs($this->owner)->test(ItemForm::class, ['id' => $rivalItem->id])->assertNotFound();

        // The stored-path map is locked against browser edits.
        $edit = Livewire::actingAs($this->owner)->test(ItemForm::class, ['id' => $item->id]);
        try {
            $edit->set('storedPhotos', ['s0' => 'products/999/evil.jpg']);
            $this->fail('storedPhotos must be locked.');
        } catch (\Throwable $e) {
            $this->assertStringContainsString('locked', strtolower($e->getMessage()));
        }

        // The Action keeps only the item's own paths: foreign paths, and a
        // "replacement" of the rival's photo, are dropped — nothing is attached,
        // written or deleted outside this item.
        foreach ([[$mine, $rivalPhoto, '../../.env'], [$mine, new ItemPhotoReplacement($rivalPhoto, $this->jpg('r.jpg'))]] as $ordered) {
            app(SaveItemPhotosAction::class)->handle($item, $ordered);
            $this->assertSame($mine, $item->refresh()->image_path);
            $this->assertSame(0, $item->images()->count());
        }
        Storage::disk('public')->assertExists([$mine, $rivalPhoto]);
        $this->assertSame([$mine], Storage::disk('public')->files('products/'.$this->store->id));

        // Replacing our own photo deletes only ours.
        app(SaveItemPhotosAction::class)->handle($item, [new ItemPhotoReplacement($mine, $this->jpg('n.jpg'))]);
        Storage::disk('public')->assertMissing($mine);
        Storage::disk('public')->assertExists([$rivalPhoto, (string) $item->refresh()->image_path]);
        $this->assertSame($rivalPhoto, $rivalItem->refresh()->image_path);
    }

    public function test_the_detail_page_shows_stored_photos_and_refuses_unsafe_paths(): void
    {
        $this->addForm()->set('incomingPhotos', [$this->jpg('a.jpg'), $this->jpg('b.jpg')])->call('submit');
        $item = Item::query()->where('name', 'Basmati Rice')->firstOrFail();
        ItemImage::query()->create(['item_id' => $item->id, 'path' => 'products/1/../../../.env', 'position' => 5]);
        ItemImage::query()->create(['item_id' => $item->id, 'path' => 'javascript:alert(1)', 'position' => 6]);

        $this->approveProduct($item);
        $page = $this->get(route('customer.item', ['id' => $item->id]))->assertOk();

        foreach ($this->pathsOf($item) as $index => $path) {
            if ($index < 2) {
                $page->assertSee(asset('uploads/'.$path), false);
            }
        }
        $page->assertDontSee('.env', false)->assertDontSee('javascript:alert', false);

        $this->assertNull(ItemPhotoUrl::for('products/1/../x.jpg'));
        $this->assertNull(ItemPhotoUrl::for('/etc/passwd'));
        $this->assertSame('https://cdn.example.test/a.jpg', ItemPhotoUrl::for('https://cdn.example.test/a.jpg'));
    }

    public function test_variations_added_on_the_add_screen_show_on_the_detail_page(): void
    {
        $subcategory = $this->ownCategory($this->category);
        $size = CatalogAttribute::query()->create([
            'category_id' => $subcategory->id, 'name' => 'Pack size', 'input_type' => AttributeInputType::Dropdown,
            'is_required' => false, 'is_variation' => true, 'sort_order' => 0,
        ]);
        $fiveKg = $size->options()->create(['value' => '5 kg', 'sort_order' => 0]);
        $size->options()->create(['value' => '10 kg', 'sort_order' => 1]);

        $this->addForm()
            ->set('form.product_type', 'variable')
            ->call('addVariantRow')
            ->call('submit')
            ->assertHasErrors(["newVariants.0.options.{$size->id}", 'newVariants.0.price_rupees', 'newVariants.0.stock_qty'])
            ->set("newVariants.0.options.{$size->id}", (string) $fiveKg->id)
            ->set('newVariants.0.compare_at_rupees', '600')
            ->set('newVariants.0.price_rupees', '550')
            ->set('newVariants.0.stock_qty', '6')
            ->call('submit')
            ->assertHasNoErrors();

        $product = Item::query()->whereNull('parent_item_id')->where('name', 'Basmati Rice')->firstOrFail();
        $variant = $product->variants()->sole();

        $this->assertTrue($product->isVariable());
        $this->assertSame('5 kg', $variant->unit_label, 'Label made from the chosen option.');
        $this->assertSame(55000, $variant->price_paise, 'Rupees in, integer paise stored.');
        $this->assertSame(60000, $variant->compare_at_price_paise);
        $this->assertSame(55000, $product->price_paise, 'The product row shows its cheapest variation.');
        $this->assertSame(0, $product->stock_qty, 'Only variations sell.');
        $this->assertFalse($variant->status->canSell(), 'Waits with its product.');
        $this->assertStringContainsString('Sent to ZooneOne for approval', (string) session('success'));

        Livewire::actingAs($this->owner)->test(ItemForm::class, ['id' => $product->id])
            ->assertSee('1 variation');

        $this->approveProduct($product);
        $this->assertTrue($variant->refresh()->status->canSell(), 'Live with its product.');
        $this->get(route('customer.item', ['id' => $product->id]))->assertOk()
            ->assertSee('5 kg')->assertSee('₹550.00')->assertSee('6 in stock')
            ->assertDontSee('20 in stock');
    }

    /** Never the label of the field above the button, such as Selling price or SKU. */
    #[TestWith([BusinessType::Food])]
    #[TestWith([BusinessType::Product])]
    public function test_the_photo_button_of_a_variation_reads_upload(BusinessType $type): void
    {
        $this->marketplaceCategory->forceFill(['business_type' => $type->value])->save();
        $size = CatalogAttribute::query()->create([
            'category_id' => $this->ownCategory($this->category)->id, 'name' => 'Size', 'input_type' => AttributeInputType::Dropdown,
            'is_required' => false, 'is_variation' => true, 'sort_order' => 0,
        ]);
        $half = $size->options()->create(['value' => 'Half', 'sort_order' => 0]);
        $labels = fn (mixed $page): array => preg_match_all('~<span data-upload-label>(.*?)</span>~', $page->html(), $found) ? $found[1] : [];

        $form = $this->addForm()->set('form.product_type', 'variable')->call('addVariantRow');
        $this->assertSame(['Upload', 'Upload'], $labels($form), 'Add: the row, then the main photos.');

        $food = $type === BusinessType::Food;
        $form->set("newVariants.0.options.{$size->id}", (string) $half->id)->set('newVariants.0.price_rupees', '100')
            ->set('newVariants.0.stock_qty', $food ? '' : '5')->set('form.stock_qty', $food ? '' : '20')
            ->set('form.food_type', $food ? 'veg' : '')->call('submit')->assertHasNoErrors();

        $product = Item::query()->whereNull('parent_item_id')->where('name', 'Basmati Rice')->firstOrFail();
        $card = Livewire::actingAs($this->owner)->test(ItemVariants::class, ['itemId' => $product->id])
            ->call('edit', $product->variants()->sole()->id);
        $this->assertSame(['Upload'], $labels($card), 'Edit: the Variations card.');
    }
}
