<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Banner\Data\HomeBannerData;
use App\Actions\Banner\SaveHomeBannerAction;
use App\Actions\Catalog\Data\ItemPhotoReplacement;
use App\Actions\Catalog\SaveCategoryImageAction;
use App\Actions\Catalog\SaveItemPhotosAction;
use App\Actions\Catalog\SaveVariantImageAction;
use App\Actions\Coupon\SaveCouponImageAction;
use App\Actions\Seller\Data\StoreStorefrontData;
use App\Actions\Seller\StoreFssaiAction;
use App\Actions\Seller\StoreSellerDocumentAction;
use App\Actions\Seller\UpdateStoreStorefrontAction;
use App\Actions\Setting\Data\BusinessSettingsData;
use App\Actions\Setting\SaveBusinessSettingsAction;
use App\Enums\BusinessType;
use App\Enums\RefundReason;
use App\Enums\SellerDocumentType;
use App\Exceptions\PictureRefusedException;
use App\Models\Category;
use App\Models\Item;
use App\Models\RefundRequest;
use App\Models\SellerDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Admin\Banner\Livewire\HomeBannerForm;
use Modules\Admin\Category\CategoryLevel;
use Modules\Admin\Category\Livewire\CategoryForm;
use Modules\Customer\Order\Livewire\OrderReturns;
use Modules\Seller\Account\Livewire\KycDocuments;
use Modules\Seller\Catalog\Livewire\ItemForm;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\Smoke\Concerns\DrivesCustomerOrders;
use Tests\Smoke\Concerns\MakesCoupons;
use Tests\Smoke\Concerns\MakesPictures;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\TestCase;

/**
 * Every place a picture is uploaded reduces it, and a picture refused at the
 * last step shows its message under its field and leaves nothing half saved.
 *
 *   php artisan test --filter=PictureUploadPlacesSmokeTest
 */
final class PictureUploadPlacesSmokeTest extends TestCase
{
    use DrivesCustomerOrders;
    use MakesCoupons;
    use MakesPictures;
    use MakesSubcategories;
    use RefreshDatabase;

    private static ?string $photo = null;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);
        Storage::fake('local');
        $this->buildOrderFixture('pictures');
    }

    /** Over 1 MB, held upright (so stored on its side), with camera details. */
    private function photo(): UploadedFile
    {
        self::$photo ??= $this->phonePhoto($this->detailed(2600, 1300), 6);
        $this->assertGreaterThan(1_000_000, strlen(self::$photo));

        return $this->upload('IMG_2026.jpg', self::$photo);
    }

    /** Passes the form's checks, then cannot be opened. */
    private function damaged(): UploadedFile
    {
        return $this->upload('damaged.jpg', $this->jpgClaiming(1600, 1200));
    }

    private function assertReduced(string $disk, ?string $path, int $longest): void
    {
        $this->assertNotNull($path);
        $file = Storage::disk($disk)->path($path);
        [$width, $height] = getimagesize($file);

        $this->assertLessThan(1_000_000, filesize($file), $path);
        $this->assertLessThanOrEqual($longest, $height, $path);
        $this->assertEqualsWithDelta(0.5, $width / $height, 0.01, "{$path} is upright and in proportion");
        $this->assertStringNotContainsString('GPS-', (string) file_get_contents($file), $path);
    }

    public function test_every_public_picture_is_reduced(): void
    {
        $banner = app(SaveHomeBannerAction::class)->handle(
            HomeBannerData::fromArray(['link_type' => 'none', 'sort_order' => '1', 'is_active' => true]), $this->photo(), null, $this->photo());
        $this->assertReduced('public', $banner->image_path, 1920);
        $this->assertReduced('public', $banner->mobile_image_path, 1280);

        app(SaveCategoryImageAction::class)->handle($this->category, $this->photo());
        $this->assertReduced('public', $this->category->refresh()->image_path, 1000);

        $store = app(UpdateStoreStorefrontAction::class)->handle($this->store, new StoreStorefrontData(null, 20, $this->photo(), $this->photo()));
        $this->assertReduced('public', $store->logo_path, 800);
        $this->assertReduced('public', $store->cover_path, 1920);
        $this->assertNotNull($store->logoUrl());

        $coupon = app(SaveCouponImageAction::class)->handle((int) $this->store->id, $this->makeCoupon(), $this->photo());
        $this->assertReduced('public', $coupon->image_path, 1600);
        $this->assertNotNull($coupon->imageUrl());
    }

    public function test_item_and_variation_photos_are_reduced(): void
    {
        $item = $this->makePublishedItem();
        $photos = app(SaveItemPhotosAction::class);
        $photos->handle($item, [$this->photo(), $this->photo()]);
        $this->assertReduced('public', $cover = $item->refresh()->image_path, 1600);
        $this->assertReduced('public', $item->images()->value('path'), 1600);

        $photos->handle($item, [new ItemPhotoReplacement($cover, $this->photo())]);
        $this->assertReduced('public', $item->refresh()->image_path, 1600);
        $this->assertCount(1, Storage::disk('public')->allFiles());

        app(SaveVariantImageAction::class)->handle($item, $this->photo());
        $this->assertReduced('public', $item->refresh()->image_path, 1600);
    }

    public function test_private_pictures_are_reduced_and_stay_private(): void
    {
        $settings = app(SaveBusinessSettingsAction::class)->handle(
            BusinessSettingsData::fromArray(['business_name' => 'ZooneOne']), $this->photo(), false, $icon = UploadedFile::fake()->image('i.png', 32, 32));
        $this->assertReduced('local', $settings->logo_path, 800);
        $this->assertSame(file_get_contents($icon->getRealPath()), Storage::disk('local')->get($settings->favicon_path), 'The favicon is stored as sent.');

        $paper = app(StoreSellerDocumentAction::class)->handle($this->store->account, SellerDocumentType::PanCardFront, $this->photo(), $this->owner);
        $this->assertReduced('local', $paper->path, 2400);
        $this->assertSame(Storage::disk('local')->size($paper->path), (int) $paper->size_bytes);

        $this->marketplaceCategory->forceFill(['business_type' => BusinessType::Food->value])->save();
        app(StoreFssaiAction::class)->submit($this->store->refresh(), null, $this->photo());
        $this->assertReduced('local', SellerDocument::query()->where('type', SellerDocumentType::FssaiLicence->value)->sole()->path, 2400);

        $order = $this->makePlacedOrder([[$this->makePublishedItem(), 1]]);
        $this->walkToDelivered($order);
        Livewire::actingAs($this->customer)->test(OrderReturns::class, ['id' => $order->id])
            ->set('include.'.$order->lines()->value('id'), true)->set('reason', RefundReason::Damaged->value)
            ->set('note', 'The box arrived crushed and leaking.')->set('photo', $this->photo())
            ->call('submit')->assertHasNoErrors();
        $this->assertReduced('local', RefundRequest::query()->sole()->photo_path, 1600);

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    /** Two photos, the second damaged: the item is not half saved, and saving again makes one item. */
    public function test_a_damaged_item_photo_shows_on_its_tile_and_saves_nothing(): void
    {
        $form = Livewire::actingAs($this->owner)->test(ItemForm::class)
            ->set('form.category_id', (string) $this->ownCategory($this->category)->id)
            ->set('form.name', 'Half Saved')->set('form.unit_label', '1 kg')->set('form.price_rupees', '120')->set('form.stock_qty', '20')
            ->set('incomingPhotos', [UploadedFile::fake()->image('ok.jpg', 60, 60), $this->damaged()])->assertHasNoErrors();
        [, $second] = $form->get('photoOrder');

        $form->call('submit')->assertHasErrors('newPhotos.'.$second)->assertSee('damaged or incomplete')
            ->assertDispatched('crud-focus-invalid', field: 'newPhotos.'.$second)->assertNoRedirect();
        $this->assertSame(0, Item::query()->where('name', 'Half Saved')->count());
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertNull(session('success'));

        $form->call('removePhoto', $second)->call('submit')->assertHasNoErrors()->assertRedirect();
        $this->assertSame(1, Item::query()->where('name', 'Half Saved')->count());
    }

    public function test_a_damaged_picture_shows_under_its_own_field(): void
    {
        $this->actingAs($this->marketplaceAdmin);
        Livewire::test(HomeBannerForm::class)
            ->set('form.image', UploadedFile::fake()->image('hero.jpg', 1200, 900))->set('form.mobile_image', $this->damaged())
            ->call('submit')->assertHasErrors('form.mobile_image')->assertHasNoErrors('form.image');

        Livewire::test(CategoryForm::class, ['level' => CategoryLevel::Subcategory])
            ->set('form.parent_id', (string) $this->marketplaceCategory->id)->set('form.name', 'Fruits')->set('form.sort_order', '0')
            ->set('image', $this->damaged())->call('submit')->assertHasErrors('image');
        $this->assertSame(0, Category::query()->where('name', 'Fruits')->count());

        Livewire::actingAs($this->owner)->test(KycDocuments::class)->call('openUpload', SellerDocumentType::PanCardFront->value)
            ->set('upload', $this->damaged())->call('save')->assertHasErrors('upload')->assertNoRedirect();

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    /** A replaced logo is kept when the cover sent with it is refused. */
    public function test_a_refused_cover_does_not_lose_the_saved_logo(): void
    {
        $update = app(UpdateStoreStorefrontAction::class);
        $logo = $update->handle($this->store, new StoreStorefrontData(null, 20, UploadedFile::fake()->image('l.png', 90, 90), null))->logo_path;

        try {
            $update->handle($this->store, new StoreStorefrontData(null, 20, UploadedFile::fake()->image('n.png', 90, 90), $this->damaged()));
            $this->fail('The cover was accepted.');
        } catch (PictureRefusedException) {
            $this->assertSame([$logo], Storage::disk('public')->allFiles());
        }
    }

    public function test_too_many_pixels_are_refused_while_choosing(): void
    {
        Livewire::actingAs($this->owner)->test(ItemForm::class)
            ->set('incomingPhotos', [$this->upload('bomb.png', $this->pngClaiming(30000, 30000))])
            ->assertHasErrors('incomingPhotos')->assertSee('too large to process')->assertSet('photoOrder', []);
    }

    /** No Action may write an upload itself. The favicon and PDFs are kept as sent on purpose. */
    public function test_no_action_stores_an_upload_past_the_service(): void
    {
        $direct = [];

        foreach (['app', 'modules'] as $root) {
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path($root))) as $file) {
                if ($file->getExtension() === 'php'
                    && preg_match_all('/\$\w+\??->store(?:As|Publicly|PubliclyAs)?\([^)]*(?:\'local\'|\'public\'|DISK)/', (string) file_get_contents($file->getPathname()), $found) > 0) {
                    $direct[$file->getFilename()] = $found[0];
                }
            }
        }

        $this->assertSame(['DocumentStore.php' => 1, 'SaveBusinessSettingsAction.php' => 1],
            collect($direct)->map(fn (array $calls): int => count($calls))->sortKeys()->all());
        $this->assertStringStartsWith('$favicon->store(', $direct['SaveBusinessSettingsAction.php'][0]);
    }
}
