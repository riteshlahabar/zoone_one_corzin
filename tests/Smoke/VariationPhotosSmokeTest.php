<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\DeleteOwnListingAction;
use App\Enums\AttributeInputType;
use App\Models\CatalogAttribute;
use App\Models\Item;
use App\Models\ItemImage;
use App\Support\ItemPhotoUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Customer\Catalog\Livewire\ItemDetail;
use Modules\Seller\Catalog\Livewire\ItemForm;
use Modules\Seller\Catalog\Livewire\ItemVariants;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\MakesPictures;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\TestCase;

/**
 * Several photos for each variation: on the Add item rows, in the Variations
 * card and on the product page. Photos are told apart by their width.
 *
 *   php artisan test --filter=VariationPhotosSmokeTest
 */
final class VariationPhotosSmokeTest extends TestCase
{
    use BuildsACustomerBasket, MakesPictures, MakesSubcategories, RefreshDatabase;

    private CatalogAttribute $colour;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);
        $this->buildBasketFixture('variation-photos');
        $this->colour = CatalogAttribute::query()->create([
            'category_id' => $this->ownCategory($this->category)->id, 'name' => 'Colour', 'input_type' => AttributeInputType::Dropdown,
            'is_required' => false, 'is_variation' => true, 'sort_order' => 0,
        ]);
        foreach (['Black', 'Blue', 'Red'] as $position => $value) {
            $this->colour->options()->create(['value' => $value, 'sort_order' => $position]);
        }
    }

    private function jpg(int $width): UploadedFile
    {
        return UploadedFile::fake()->image("{$width}.jpg", $width, 40);
    }

    /** @param  list<string>  $colours  one row each, priced 100, 200, … */
    private function addForm(array $colours): mixed
    {
        $form = Livewire::actingAs($this->owner)->test(ItemForm::class)
            ->set('form.category_id', (string) $this->colour->category_id)
            ->set('form.name', 'Phone')
            ->set('form.product_type', 'variable');

        foreach ($colours as $i => $colour) {
            $form->call('addVariantRow')
                ->set("newVariants.{$i}.options.{$this->colour->id}", (string) $this->colour->options()->where('value', $colour)->value('id'))
                ->set("newVariants.{$i}.price_rupees", (string) (100 * ($i + 1)))
                ->set("newVariants.{$i}.stock_qty", '5');
        }

        return $form;
    }

    private function product(): Item
    {
        return Item::query()->whereNull('parent_item_id')->where('name', 'Phone')->firstOrFail();
    }

    private function variation(string $colour): Item
    {
        return $this->product()->variants()->where('unit_label', $colour)->firstOrFail();
    }

    /** @return list<string> cover first */
    private function pathsOf(Item $item): array
    {
        return array_values(array_filter([$item->image_path, ...$item->images()->pluck('path')]));
    }

    /** @return list<int> */
    private function widthsOf(Item $item): array
    {
        return array_map(fn (string $path): int => getimagesize(Storage::disk('public')->path($path))[0], $this->pathsOf($item));
    }

    /** Black 41 42 43 (cover 41), Blue 51 52, Red none, product 61 62. */
    private function savedPhone(): Item
    {
        $this->addForm(['Black', 'Blue', 'Red'])
            ->set('variationPhotos.r1', [$this->jpg(41), $this->jpg(42), $this->jpg(43)])
            ->set('variationPhotos.r2', [$this->jpg(51), $this->jpg(52)])
            ->set('incomingPhotos', [$this->jpg(61), $this->jpg(62)])
            ->call('submit')->assertHasNoErrors();

        return $this->product();
    }

    public function test_a_product_is_saved_with_several_photos_on_each_variation(): void
    {
        $form = $this->addForm(['Black', 'Blue'])
            ->assertSee('0 of 8 photos')->assertDontSee('after saving')
            ->set('variationPhotos.r1', [$this->jpg(41), $this->jpg(42), $this->jpg(43)])
            ->set('variationPhotos.r2', [$this->jpg(51), $this->jpg(52)])
            ->set('variationPhotos.r2', [$this->jpg(53)]) // A second pick adds.
            ->assertHasNoErrors()->assertSee('3 of 8 photos')->assertSee('52.jpg');

        [$black, $blue] = array_column($form->get('newVariants'), 'photos');
        $form->call('makeVariationCover', 'r1', $black[2])
            ->call('removeVariationPhoto', 'r2', $blue[0])
            ->call('removeVariationPhoto', 'r2', $black[0]) // Another row's photo: ignored.
            ->set('incomingPhotos', [$this->jpg(61)])
            ->call('submit')->assertHasNoErrors();

        $this->assertSame([43, 41, 42], $this->widthsOf($this->variation('Black')));
        $this->assertSame([52, 53], $this->widthsOf($this->variation('Blue')));
        $this->assertSame([61], $this->widthsOf($this->product()));
        foreach ($this->pathsOf($this->variation('Blue')) as $path) {
            $this->assertTrue(ItemPhotoUrl::isStored($path, (int) $this->store->id));
        }
        $this->assertCount(6, Storage::disk('public')->allFiles());
    }

    public function test_photos_stay_with_their_row_when_rows_or_the_subcategory_change(): void
    {
        $form = $this->addForm(['Black', 'Blue', 'Red'])
            ->set('variationPhotos.r1', [$this->jpg(41)])
            ->set('variationPhotos.r2', [$this->jpg(51)])
            ->set('variationPhotos.r3', [$this->jpg(71)])
            ->call('removeVariantRow', 0)
            ->set('variationPhotos.r1', [$this->jpg(99)])  // Was still uploading when its row went.
            ->set('variationPhotos.r3', [$this->jpg(72)]);
        $this->assertCount(3, $form->get('newPhotos'), 'The removed row left nothing behind.');

        $other = $this->ownCategory($this->category, name: 'Other');
        $form->set('form.category_id', (string) $other->id)
            ->set('form.category_id', (string) $this->colour->category_id);

        foreach (['Blue', 'Red'] as $i => $colour) {
            $form->set("newVariants.{$i}.options.{$this->colour->id}", (string) $this->colour->options()->where('value', $colour)->value('id'));
        }
        $form->call('submit')->assertHasNoErrors();

        $this->assertSame([51], $this->widthsOf($this->variation('Blue')));
        $this->assertSame([71, 72], $this->widthsOf($this->variation('Red')));
    }

    public function test_a_bad_file_is_named_on_its_own_row_and_holds_the_save(): void
    {
        $bad = UploadedFile::fake()->create('scan.gif', 5, 'image/gif');
        $form = $this->addForm(['Black', 'Blue'])
            ->set('variationPhotos.r1', [$this->jpg(41)])
            ->set('variationPhotos.r2', [$bad, $this->jpg(51)])
            ->assertHasErrors('variationPhotos.r2')->assertHasNoErrors('variationPhotos.r1')
            ->assertSee('"scan.gif" must be a JPG, PNG or WEBP image.')
            ->assertDispatched('crud-focus-invalid', field: 'variationPhotos.r2');
        $this->assertCount(1, $form->get('newVariants.1.photos'), 'The good file is kept.');

        $form->call('submit')->assertHasErrors('variationPhotos.r2')->assertNoRedirect()
            ->assertDispatched('crud-focus-invalid', field: 'variationPhotos.r2');
        $this->assertSame(0, Item::query()->where('name', 'Phone')->count());

        // The row above goes: the message stays with its own row.
        $form->call('removeVariantRow', 0)->assertHasErrors('variationPhotos.r2')
            ->set('variationPhotos.r2', array_map(fn (int $w) => $this->jpg($w), range(60, 67)))
            ->assertSee('you can add at most 8 photos')->assertSee('8 of 8 photos')
            ->call('submit')->assertHasNoErrors();
        $this->assertCount(8, $this->pathsOf($this->variation('Blue')));
    }

    /** A simple product has no rows, so a file refused in one cannot hold it back unseen. */
    public function test_switching_to_simple_drops_the_rows_photos(): void
    {
        $this->addForm(['Black'])
            ->set('variationPhotos.r1', [$this->jpg(41), UploadedFile::fake()->create('scan.gif', 5, 'image/gif')])
            ->set('form.product_type', 'simple')
            ->set('form.unit_quantity', '1')->set('form.selling_unit_id', $this->unitId('piece'))->set('form.price_rupees', '90')->set('form.stock_qty', '3')
            ->call('submit')->assertHasNoErrors();

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    /** A picture that cannot be opened in the second row undoes the first row's files too. */
    public function test_a_damaged_photo_shows_on_its_tile_and_saves_nothing(): void
    {
        $form = $this->addForm(['Black', 'Blue'])
            ->set('variationPhotos.r1', [$this->jpg(41)])
            ->set('variationPhotos.r2', [$this->upload('damaged.jpg', $this->jpgClaiming(1600, 1200))])->assertHasNoErrors();
        [$token] = $form->get('newVariants.1.photos');

        $form->call('submit')->assertHasErrors('newPhotos.'.$token)
            ->assertDispatched('crud-focus-invalid', field: 'newPhotos.'.$token)->assertNoRedirect();
        $this->assertSame(0, Item::query()->where('name', 'Phone')->count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_the_variations_card_adds_removes_and_changes_the_cover(): void
    {
        $product = $this->savedPhone();
        $black = $this->variation('Black');
        $removed = $black->image_path;

        $card = Livewire::actingAs($this->owner)->test(ItemVariants::class, ['itemId' => $product->id])
            ->assertSee('+2')->call('edit', $black->id)->assertSee('3 of 8 photos')
            ->set('incomingPhotos', [$this->jpg(44)]);
        [$first, , $third] = $card->get('photoOrder');
        $card->call('makeCover', $third)->call('removePhoto', $first)
            ->call('save')->assertHasNoErrors()->assertSet('photoOrder', []);

        $this->assertSame([43, 42, 44], $this->widthsOf($black->refresh()));
        Storage::disk('public')->assertMissing($removed);

        // Opening the next one shows only its own photos, and a plain save keeps them.
        $blue = $this->variation('Blue');
        $before = $this->pathsOf($blue);
        $card->call('edit', $blue->id)->assertSee('2 of 8 photos')->call('save')->assertHasNoErrors();
        $this->assertSame($before, $this->pathsOf($blue->refresh()));

        $card->call('edit', $blue->id)
            ->call('removePhoto', 's0')->call('removePhoto', 's1')->call('save')->assertHasNoErrors();
        $this->assertSame([], $this->pathsOf($blue->refresh()));
        Storage::disk('public')->assertMissing($before);
    }

    /** A single image saved before this change is the cover, and stays it. */
    public function test_an_older_single_image_stays_the_cover(): void
    {
        $this->savedPhone();
        $red = $this->variation('Red');
        Storage::disk('public')->put($old = 'products/'.$this->store->id.'/old.jpg', $this->jpg(71)->getContent());
        $red->forceFill(['image_path' => $old])->save();

        Livewire::actingAs($this->owner)->test(ItemVariants::class, ['itemId' => $this->product()->id])
            ->call('edit', $red->id)->assertSee('1 of 8 photos')
            ->set('incomingPhotos', [$this->jpg(72)])->call('save')->assertHasNoErrors();

        $this->assertSame($old, $red->refresh()->image_path);
        $this->assertSame([71, 72], $this->widthsOf($red));
    }

    /** IDOR: another store's variation cannot be opened, changed or have its files removed. */
    public function test_another_stores_variation_is_refused(): void
    {
        $mine = $this->savedPhone();
        $rival = $this->makeRivalStore('variation-photos');
        $theirs = $this->makeRivalItem($rival);
        $theirPhoto = 'products/'.$rival->id.'/theirs.jpg';
        Storage::disk('public')->put($theirPhoto, 'x');
        $theirs->forceFill(['parent_item_id' => $this->makeRivalItem($rival, 'Rival phone')->id, 'image_path' => $theirPhoto])->save();

        $card = Livewire::actingAs($this->owner)->test(ItemVariants::class, ['itemId' => $mine->id])
            ->call('edit', $theirs->id)->assertSet('editingId', null)->assertSet('storedPhotos', [])
            ->call('delete', $theirs->id);
        $this->assertSame($theirPhoto, $theirs->refresh()->image_path);
        Storage::disk('public')->assertExists($theirPhoto);

        foreach (['editingId' => $theirs->id, 'itemId' => $theirs->parent_item_id, 'storedPhotos' => ['s0' => $theirPhoto]] as $property => $value) {
            try {
                $card->set($property, $value);
                $this->fail("{$property} must be locked.");
            } catch (\Throwable $e) {
                $this->assertStringContainsString('locked', strtolower($e->getMessage()));
            }
        }
    }

    public function test_deleting_removes_the_files_nobody_else_uses(): void
    {
        $product = $this->savedPhone();
        $blue = $this->variation('Blue');
        [$cover, $second] = $this->pathsOf($blue);
        ItemImage::query()->create(['item_id' => $product->id, 'path' => $second, 'position' => 9]);

        Livewire::actingAs($this->owner)->test(ItemVariants::class, ['itemId' => $product->id])->call('delete', $blue->id);
        Storage::disk('public')->assertMissing($cover);
        Storage::disk('public')->assertExists($second);

        app(DeleteOwnListingAction::class)->handle($product->refresh());
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame(0, ItemImage::query()->count());
    }

    public function test_the_product_page_leads_with_every_photo_of_the_chosen_variation(): void
    {
        $product = $this->approveProduct($this->savedPhone());
        $main = $this->pathsOf($product);
        $black = $this->variation('Black');
        $blue = $this->variation('Blue');
        // A photo both use is shown once, in the variation's place.
        ItemImage::query()->create(['item_id' => $blue->id, 'path' => $main[0], 'position' => 9]);
        $urls = fn (array $paths): array => array_map(fn (string $path) => ItemPhotoUrl::for($path), $paths);

        $page = Livewire::test(ItemDetail::class, ['id' => $product->id]);
        $this->assertSame($urls($main), $page->viewData('photos'), 'Nothing chosen: the main photos.');

        $page->call('chooseOption', $black->id);
        $this->assertSame($urls([...$this->pathsOf($black), ...$main]), $page->viewData('photos'));
        $page->assertSeeHtml('aria-label="Photo 5 of 5"');

        $page->call('chooseOption', $blue->id);
        $this->assertSame($urls([...$this->pathsOf($blue), $main[1]]), $page->viewData('photos'));

        $page->call('chooseOption', $this->variation('Red')->id);
        $this->assertSame($urls($main), $page->viewData('photos'), 'No photos of its own: the main photos.');
    }
}
