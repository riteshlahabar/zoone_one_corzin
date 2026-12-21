<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Seller\StoreSellerDocumentAction;
use App\Enums\SellerDocumentType;
use App\Models\BusinessSetting;
use App\Models\Coupon;
use App\Models\Item;
use App\Pictures\DocumentStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\WithFileUploads;
use Livewire\Livewire;
use Modules\Admin\Banner\Livewire\HomeBannerForm;
use Modules\Admin\Category\Livewire\CategoryForm;
use Modules\Admin\Setting\Livewire\BusinessSettingsForm;
use Modules\Seller\Account\Livewire\KycDocuments;
use Modules\Seller\Catalog\Livewire\ItemForm;
use Modules\Seller\Catalog\Livewire\ItemList;
use Modules\Seller\Catalog\Livewire\ItemVariants;
use Modules\Seller\Marketing\Livewire\CouponForm;
use Modules\Seller\Store\Livewire\StoreStorefrontForm;
use Modules\Seller\Store\Livewire\StoreView;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\MakesCoupons;
use Tests\TestCase;

/**
 * A file refused before it reaches the screen (over Livewire's 12 MB temporary
 * limit) shows the field's own limit and holds the save back until another
 * file is chosen or the failed one is removed (WithGuardedUploads).
 */
final class FailedUploadsSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use MakesCoupons;
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);
        $this->buildBasketFixture('failed-uploads');
        $this->item = $this->makePublishedItem(price: '200');
    }

    private function tooBig(string $name = 'huge.jpg', string $mime = 'image/jpeg'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 13000, $mime);
    }

    private function message(string $limit): string
    {
        return "It must be {$limit} or smaller.";
    }

    public function test_an_optional_logo_that_failed_blocks_saving_until_it_is_removed(): void
    {
        $form = Livewire::actingAs($this->marketplaceAdmin)->test(BusinessSettingsForm::class)
            ->set('form.business_name', 'Blocked Name')
            ->set('logo', $this->tooBig())
            ->assertHasErrors('logo')
            ->assertSee($this->message('10 MB'))
            ->assertDontSee('12288')
            ->assertSeeHtml('data-clear-upload')
            ->call('submit')
            ->assertHasErrors('logo')
            ->assertSee($this->message('10 MB'))
            ->assertDispatched('crud-focus-invalid', field: 'logo')
            ->assertNoRedirect();
        $this->assertSame(0, BusinessSetting::query()->where('business_name', 'Blocked Name')->count());

        $form->set('favicon', $this->tooBig('f.png', 'image/png'))->assertHasErrors('favicon')->assertSee($this->message('10 MB'))
            ->call('clearFailedUpload', 'favicon')
            ->call('submit')->assertHasErrors('logo')->assertHasNoErrors('favicon')
            ->call('clearFailedUpload', 'logo')->assertHasNoErrors()->assertDontSeeHtml('data-clear-upload')
            ->call('submit')->assertHasNoErrors()->assertRedirect();
        $this->assertSame(1, BusinessSetting::query()->where('business_name', 'Blocked Name')->count());
    }

    public function test_a_good_file_replaces_a_failed_one(): void
    {
        Livewire::actingAs($this->marketplaceAdmin)->test(BusinessSettingsForm::class)
            ->set('logo', $this->tooBig())->assertHasErrors('logo')
            ->set('logo', UploadedFile::fake()->image('ok.png', 200, 60))->assertHasNoErrors()
            ->call('submit')->assertHasNoErrors()->assertRedirect();
    }

    /** Over PHP's own upload limits, or a dropped connection: no reason is sent. */
    public function test_a_failure_without_a_reason_shows_the_limit_and_blocks(): void
    {
        Livewire::actingAs($this->marketplaceAdmin)->test(BusinessSettingsForm::class)
            ->call('_uploadErrored', 'logo', null, false)
            ->assertSee($this->message('10 MB'))
            ->call('submit')->assertHasErrors('logo')->assertNoRedirect();
    }

    /** A file that arrived but breaks the field's rules can be dropped as well. */
    public function test_a_refused_file_can_be_removed(): void
    {
        Livewire::actingAs($this->owner)->test(StoreStorefrontForm::class)
            ->set('form.cover', UploadedFile::fake()->image('c.jpg', 1500, 500)->size(10500))
            ->call('submit')->assertHasErrors('form.cover')->assertSeeHtml('data-clear-upload')
            ->call('clearFailedUpload', 'form.cover')->assertSet('form.cover', null)
            ->call('submit')->assertHasNoErrors();
    }

    public function test_banner_store_and_coupon_images_name_their_own_limit_and_block(): void
    {
        Livewire::actingAs($this->marketplaceAdmin)->test(HomeBannerForm::class)
            ->set('form.image', UploadedFile::fake()->image('hero.jpg', 1200, 900))
            ->set('form.mobile_image', $this->tooBig())->assertSee($this->message('10 MB'))
            ->call('submit')->assertHasErrors('form.mobile_image')->assertNoRedirect();

        $this->actingAs($this->owner);
        Livewire::test(StoreStorefrontForm::class)
            ->set('form.cover', $this->tooBig())->assertSee($this->message('10 MB'))
            ->call('submit')->assertHasErrors('form.cover');

        $coupon = $this->makeCoupon();
        Livewire::test(CouponForm::class, ['id' => $coupon->id])
            ->set('form.title', 'Never saved')
            ->set('form.image', $this->tooBig())->assertSee($this->message('10 MB'))
            ->call('submit')->assertHasErrors('form.image');
        $this->assertSame(0, Coupon::query()->where('title', 'Never saved')->count());
    }

    public function test_item_photos_block_the_item_until_removed(): void
    {
        $form = Livewire::actingAs($this->owner)->test(ItemForm::class, ['id' => $this->item->id])
            ->set('form.stock_qty', '5')
            ->set('incomingPhotos', [$this->tooBig()])
            ->assertHasErrors('incomingPhotos')->assertSee($this->message('10 MB'))
            ->call('submit')->assertHasErrors('incomingPhotos')
            ->call('clearFailedUpload', 'incomingPhotos')->assertHasNoErrors();

        // Over the field's own limit but under Livewire's: the same.
        $form->set('incomingPhotos', [UploadedFile::fake()->image('three.jpg')->size(10500)])
            ->assertSee('larger than 10 MB')
            ->call('submit')->assertHasErrors('incomingPhotos')
            ->set('incomingPhotos', [UploadedFile::fake()->image('ok.jpg', 40, 40)])->assertHasNoErrors('incomingPhotos');

        // A tile's Replace shows its message on the tile, and goes with it.
        $token = $form->get('photoOrder')[0];
        $form->set('replacementPhotos.'.$token, $this->tooBig())
            ->assertHasErrors('newPhotos.'.$token)->assertSee($this->message('10 MB'))
            ->call('submit')->assertHasErrors('newPhotos.'.$token)
            ->call('removePhoto', $token)->assertHasNoErrors('newPhotos.'.$token)->assertSet('failedUploads', []);
    }

    public function test_documents_and_imports_name_their_own_limit(): void
    {
        $this->actingAs($this->owner);
        $pdf = $this->tooBig('scan.pdf', 'application/pdf');

        Livewire::test(KycDocuments::class)
            ->call('openUpload', SellerDocumentType::GstCertificate->value)
            ->set('upload', $pdf)->assertSee('It must be a PDF of 4 MB or smaller, or a photo of 10 MB or smaller.')
            ->call('save')->assertHasErrors('upload')->assertSee('It must be a PDF of 4 MB or smaller, or a photo of 10 MB or smaller.')
            ->call('closeUpload')->assertSet('failedUploads', []);
        $this->assertSame([4096, 10240], [DocumentStore::PDF_MAX_KILOBYTES, StoreSellerDocumentAction::MAX_KILOBYTES]);

        Livewire::test(StoreView::class, ['id' => $this->store->id])
            ->set('fssaiNumber', '12345678901234')->set('fssaiFile', $pdf)
            ->call('submitFssai')->assertHasErrors('fssaiFile');
        $this->assertNotSame('12345678901234', $this->store->refresh()->fssai);

        Livewire::test(ItemList::class)->call('openImport')
            ->set('importFile', $this->tooBig('items.csv', 'text/csv'))->assertSee($this->message('5 MB'))
            ->call('import')->assertHasErrors('importFile')
            ->call('openImport')->assertSet('failedUploads', []);
    }

    /** The guard must not widen what a browser can call or set. */
    public function test_the_guard_exposes_nothing_to_the_browser(): void
    {
        $form = Livewire::actingAs($this->marketplaceAdmin)->test(BusinessSettingsForm::class);
        $form->call('clearFailedUpload', 'form')->assertSet('form.business_name', fn ($name) => $name !== null);

        $public = array_map(fn ($m) => $m->getName(), array_filter(
            (new \ReflectionClass(BusinessSettingsForm::class))->getMethods(\ReflectionMethod::IS_PUBLIC),
            fn ($m) => $m->getDeclaringClass()->getName() !== Component::class,
        ));
        $this->assertNotContains('validate', $public);
        $this->assertNotContains('livewireUploadErrored', $public);
    }

    /** A new screen must use the guarded trait, not Livewire's own. */
    public function test_every_upload_screen_uses_the_guard(): void
    {
        $bare = [];

        foreach (['app', 'modules'] as $root) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path($root))) as $file) {
                if ($file->getExtension() === 'php' && str_contains((string) file_get_contents($file->getPathname()), class_basename(WithFileUploads::class).';')) {
                    $bare[] = $file->getFilename();
                }
            }
        }

        $this->assertSame(['WithGuardedUploads.php'], $bare);
    }

    public function test_a_category_image_that_failed_blocks_saving_until_it_is_removed(): void
    {
        Livewire::actingAs($this->marketplaceAdmin)->test(CategoryForm::class, ['id' => $this->marketplaceCategory->id])
            ->set('form.name', 'Renamed Category')
            ->set('image', $this->tooBig())
            ->assertHasErrors('image')->assertSee($this->message('10 MB'))->assertSeeHtml('data-clear-upload')
            ->call('submit')->assertHasErrors('image')->assertNoRedirect()
            ->call('clearFailedUpload', 'image')->assertHasNoErrors()
            ->call('submit')->assertHasNoErrors()->assertRedirect();
        $this->assertSame('Renamed Category', $this->marketplaceCategory->refresh()->name);
    }

    /** A file the browser can pick but no one can preview must not break the page. */
    public function test_a_file_that_is_not_an_image_shows_the_fields_message(): void
    {
        $this->item->forceFill(['product_type' => 'variable'])->save();
        $pdf = UploadedFile::fake()->create('scan.pdf', 20, 'application/pdf');
        $words = '"scan.pdf" must be a JPG, PNG or WEBP image.';

        Livewire::actingAs($this->owner)->test(ItemVariants::class, ['itemId' => $this->item->id])
            ->call('add')
            ->set('incomingPhotos', [$pdf])->assertHasErrors('incomingPhotos')->assertSee($words)->assertSeeHtml('data-clear-upload')
            ->call('save')->assertHasErrors('incomingPhotos')
            ->call('clearFailedUpload', 'incomingPhotos')->assertHasNoErrors('incomingPhotos')->assertSet('photoOrder', [])
            ->set('incomingPhotos', [UploadedFile::fake()->image('ok.jpg', 60, 60)])->assertHasNoErrors('incomingPhotos')->assertSeeHtml('alt="ok.jpg"');
    }

    /** Put straight into the tiles, past the picker that checks each file. */
    public function test_a_photo_tile_without_a_preview_does_not_break_the_item_form(): void
    {
        Livewire::actingAs($this->owner)->test(ItemForm::class, ['id' => $this->item->id])
            ->set('newPhotos.n9', UploadedFile::fake()->create('scan.pdf', 20, 'application/pdf'))
            ->set('photoOrder', ['n9'])->assertOk()->assertSee('scan.pdf');
    }
}
