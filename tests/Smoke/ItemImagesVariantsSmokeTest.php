<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\SaveItemPhotosAction;
use App\Models\Item;
use App\Models\ItemImage;
use App\Support\ItemPhotoUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Seller\Catalog\Livewire\ItemForm;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\MakesSellerCategories;
use Tests\TestCase;

/**
 * Multiple product photos on the seller item form (upload, reorder, cover,
 * remove) and variants entered on the Add item screen, both shown on /i/{id}.
 *
 *   php artisan test --testsuite=Smoke --filter=ItemImagesVariantsSmokeTest
 */
final class ItemImagesVariantsSmokeTest extends TestCase
{
    use BuildsACustomerBasket, RefreshDatabase;
    use MakesSellerCategories;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);
        $this->buildBasketFixture('photos');
    }

    private function addForm(string $name = 'Basmati Rice'): mixed
    {
        return Livewire::actingAs($this->owner)->test(ItemForm::class)
            ->set('form.seller_category_id', (string) $this->ownCategory($this->category)->id)
            ->set('form.name', $name)
            ->set('form.unit_label', '1 kg')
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
        $bigJpeg = UploadedFile::fake()->createWithContent('huge.jpg', "\xFF\xD8\xFF\xE0".str_repeat("\0", 2200 * 1024));

        $form = $this->addForm()
            ->set('incomingPhotos', [$this->jpg('ok.jpg'), UploadedFile::fake()->create('anim.gif', 5, 'image/gif'), $bigJpeg])
            ->assertHasErrors('incomingPhotos')
            ->assertSee('"anim.gif" must be a JPG, PNG or WEBP image.')
            ->assertSee('"huge.jpg" is larger than 2 MB.')
            ->assertDispatched('crud-focus-invalid', field: 'incomingPhotos');

        $this->assertCount(1, $form->get('photoOrder'), 'Only the valid file is kept.');

        $form->set('incomingPhotos', array_map(fn (int $i) => $this->jpg("p{$i}.jpg"), range(1, 8)))
            ->assertSee('at most 8 photos');

        $this->assertCount(SaveItemPhotosAction::MAX, $form->get('photoOrder'));
    }

    public function test_photos_save_in_the_chosen_order_with_the_chosen_cover(): void
    {
        $form = $this->addForm()->set('incomingPhotos', [$this->jpg('a.jpg'), $this->jpg('b.jpg'), $this->jpg('c.jpg')]);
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

        $names = $form->get('newPhotos');
        $this->assertSame($names[$c]->hashName(), basename($paths[0]), 'The chosen cover is items.image_path.');
        $this->assertSame($names[$b]->hashName(), basename($paths[1]));
    }

    public function test_removing_a_photo_on_edit_deletes_its_file_and_keeps_the_rest(): void
    {
        $this->addForm()->set('incomingPhotos', [$this->jpg('a.jpg'), $this->jpg('b.jpg')])->call('submit');
        $item = Item::query()->where('name', 'Basmati Rice')->firstOrFail();
        [$cover, $second] = $this->pathsOf($item);

        $edit = Livewire::actingAs($this->owner)->test(ItemForm::class, ['id' => $item->id]);
        $edit->call('removePhoto', $edit->get('photoOrder')[0])->call('submit')->assertHasNoErrors();

        Storage::disk('public')->assertMissing($cover);
        Storage::disk('public')->assertExists($second);
        $this->assertSame([$second], $this->pathsOf($item->refresh()), 'The next photo becomes the cover.');

        // A plain save with no photo change keeps the cover.
        Livewire::actingAs($this->owner)->test(ItemForm::class, ['id' => $item->id])->call('submit');
        $this->assertSame($second, $item->refresh()->image_path);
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

        // The Action keeps only the item's own paths: the rival's photo cannot
        // be attached to ours, and clearing ours deletes nothing of theirs.
        app(SaveItemPhotosAction::class)->handle($item, [$rivalPhoto, '../../.env']);

        $this->assertNull($item->refresh()->image_path);
        Storage::disk('public')->assertMissing($mine);
        Storage::disk('public')->assertExists($rivalPhoto);
        $this->assertSame($rivalPhoto, $rivalItem->refresh()->image_path);
    }

    public function test_the_detail_page_shows_stored_photos_and_refuses_unsafe_paths(): void
    {
        $this->addForm()->set('incomingPhotos', [$this->jpg('a.jpg'), $this->jpg('b.jpg')])->call('submit');
        $item = Item::query()->where('name', 'Basmati Rice')->firstOrFail();
        ItemImage::query()->create(['item_id' => $item->id, 'path' => 'products/1/../../../.env', 'position' => 5]);
        ItemImage::query()->create(['item_id' => $item->id, 'path' => 'javascript:alert(1)', 'position' => 6]);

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

    public function test_variants_added_on_the_add_screen_show_on_the_detail_page(): void
    {
        $this->addForm()
            ->call('addVariantRow')
            ->call('submit')
            ->assertHasErrors(['newVariants.0.label', 'newVariants.0.price_rupees', 'newVariants.0.stock_qty'])
            ->assertDispatched('crud-focus-invalid', field: 'newVariants.0.label')
            ->set('newVariants.0.label', '5 kg')
            ->set('newVariants.0.price_rupees', '550')
            ->set('newVariants.0.stock_qty', '6')
            ->call('submit')
            ->assertHasNoErrors();

        $product = Item::query()->whereNull('parent_item_id')->where('name', 'Basmati Rice')->firstOrFail();
        $variant = $product->variants()->sole();

        $this->assertSame(55000, $variant->price_paise, 'Rupees in, integer paise stored.');
        $this->assertTrue($variant->status->canSell(), 'Live with its product.');
        $this->assertStringContainsString('Variants card below', (string) session('success'));

        Livewire::actingAs($this->owner)->test(ItemForm::class, ['id' => $product->id])
            ->assertSee('1 variant')->assertSee('5 kg')->assertSee('₹550.00');

        $this->get(route('customer.item', ['id' => $product->id]))->assertOk()
            ->assertSee('Choose an option')
            ->assertSee('5 kg')->assertSee('₹550.00')->assertSee('6 in stock')
            ->assertSee('20 in stock');
    }
}
