<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Coupon\SaveCouponImageAction;
use App\Models\Coupon;
use App\Support\OfferImagePath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Admin\Coupon\Livewire\SellerCouponList;
use Modules\Seller\Marketing\Livewire\CouponForm;
use Modules\Seller\Marketing\Livewire\CouponList;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\MakesCoupons;
use Tests\Smoke\Concerns\ReadsAnExport;
use Tests\TestCase;

/**
 * Offer images on seller coupons: upload validation, storage under
 * offers/{sellerId}/, replace/remove deleting the old file, store scoping,
 * the image → cover → placeholder fallback on the offers pages, the safe
 * path check, and the thumbnails on both coupon lists.
 *
 *   php artisan test --testsuite=Smoke --filter=OfferImagesSmokeTest
 */
final class OfferImagesSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use MakesCoupons;
    use ReadsAnExport;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);
        $this->buildBasketFixture('offer-images');
    }

    public function test_the_upload_is_validated_by_type_and_size(): void
    {
        $coupon = $this->makeCoupon();
        $form = fn () => Livewire::actingAs($this->owner)->test(CouponForm::class, ['id' => $coupon->id]);

        $form()->set('form.image', UploadedFile::fake()->create('offer.pdf', 50, 'application/pdf'))
            ->call('submit')
            ->assertHasErrors(['form.image'])
            ->assertSee('upload a JPG, PNG or WebP image.');

        $form()->set('form.image', UploadedFile::fake()->image('big.jpg', 1200, 600)->size(10500))
            ->call('submit')
            ->assertHasErrors(['form.image' => 'max'])
            ->assertSee('The offer image must be 10 MB or smaller.');

        $this->assertNull($coupon->refresh()->image_path);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_upload_then_replace_keeps_one_file_and_remove_clears_it(): void
    {
        $coupon = $this->makeCoupon();
        $form = fn () => Livewire::actingAs($this->owner)->test(CouponForm::class, ['id' => $coupon->id]);
        $storeId = (int) $this->store->id;

        $form()->assertSee('1200 × 600 px')->assertSeeHtml('<span data-upload-label>Upload</span>')
            ->assertDontSeeHtml('<span data-upload-label>Replace</span>')
            ->set('form.image', UploadedFile::fake()->image('My Offer.png', 1200, 600))
            ->call('submit')->assertHasNoErrors();

        $first = (string) $coupon->refresh()->image_path;
        $this->assertTrue(OfferImagePath::isSafe($first, $storeId), $first);
        $this->assertStringStartsWith("offers/{$storeId}/offer-", $first);
        $this->assertStringNotContainsString('My Offer', $first);
        Storage::disk('public')->assertExists($first);

        $form()->assertSee($coupon->imageUrl())
            ->set('form.image', UploadedFile::fake()->image('second.jpg', 1200, 600))
            ->call('submit')->assertHasNoErrors();

        $second = (string) $coupon->refresh()->image_path;
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);

        // The button reads Replace, a Remove control renders, and saving
        // without a new file keeps the image.
        $form()->assertSeeHtml('<span data-upload-label>Replace</span>')
            ->assertDontSeeHtml('<span data-upload-label>Upload</span>')
            ->assertSee('removeImages.image', false)
            ->call('submit')->assertHasNoErrors();

        $this->assertSame($second, $coupon->refresh()->image_path);
        Storage::disk('public')->assertExists($second);

        // Remove clears the column and deletes the file on save (rule 5).
        $form()->set('removeImages.image', true)->call('submit')->assertHasNoErrors();
        $this->assertNull($coupon->refresh()->image_path);
        Storage::disk('public')->assertMissing($second);
    }

    public function test_another_stores_coupon_is_refused(): void
    {
        $rival = $this->makeRivalStore('offer-images');
        $theirs = $this->makeCoupon(['code' => 'RIVAL10'], (int) $rival->id);

        $this->actingAs($this->owner)->get(route('seller.coupon.edit', $theirs->id))->assertNotFound();

        try {
            app(SaveCouponImageAction::class)->handle(
                (int) $this->store->id, $theirs, UploadedFile::fake()->image('x.jpg', 100, 50),
            );
            $this->fail('Another store\'s coupon accepted an image.');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }

        $this->assertNull($theirs->refresh()->image_path);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_offers_pages_fall_back_from_image_to_cover_to_placeholder(): void
    {
        $coupon = $this->makeCoupon(['title' => 'Picture deal']);
        $placeholder = asset('assets/customer/placeholder.svg');

        $this->get(route('customer.offers'))->assertOk()->assertSee($placeholder, false);
        $this->get(route('customer.offer', $coupon->id))->assertOk()->assertSee($placeholder, false);

        $this->store->forceFill(['cover_path' => 'stores/'.$this->store->id.'/cover-abc.jpg'])->save();
        $cover = $this->store->refresh()->coverUrl();
        $this->get(route('customer.offers'))->assertOk()->assertSee($cover, false);
        $this->get(route('customer.offer', $coupon->id))->assertOk()->assertSee($cover, false);

        app(SaveCouponImageAction::class)->handle(
            (int) $this->store->id, $coupon, UploadedFile::fake()->image('deal.webp', 1200, 600),
        );
        $image = (string) $coupon->refresh()->imageUrl();
        $this->assertNotSame('', $image);
        $this->get(route('customer.offers'))->assertOk()->assertSee((string) $coupon->smallImageUrl(), false)->assertDontSee($cover, false);
        $this->get(route('customer.offer', $coupon->id))->assertOk()->assertSee($image, false);
    }

    public function test_an_unsafe_path_gets_no_url_and_is_never_deleted(): void
    {
        $storeId = (int) $this->store->id;
        $rival = $this->makeRivalStore('offer-images');
        $rivalFile = OfferImagePath::directory((int) $rival->id).'/offer-'.str_repeat('a', 24).'.jpg';
        Storage::disk('public')->put($rivalFile, 'x');

        foreach (['../.env', "offers/{$storeId}/../../.env", $rivalFile, "offers/{$storeId}/offer-zz.jpg",
            "offers/{$storeId}/offer-".str_repeat('b', 24).'.php', 'https://evil.test/x.jpg', '/etc/passwd'] as $path) {
            $this->assertFalse(OfferImagePath::isSafe($path, $storeId), $path);
        }

        $coupon = $this->makeCoupon(['title' => 'Tampered deal']);
        $coupon->forceFill(['image_path' => $rivalFile])->save();
        $this->assertNull($coupon->refresh()->imageUrl());

        $this->get(route('customer.offer', $coupon->id))->assertOk()
            ->assertDontSee($rivalFile, false)
            ->assertSee(asset('assets/customer/placeholder.svg'), false);

        // Replacing the tampered path stores a new file and never deletes the rival's.
        app(SaveCouponImageAction::class)->handle($storeId, $coupon, UploadedFile::fake()->image('n.jpg', 1200, 600));
        $this->assertTrue(OfferImagePath::isSafe((string) $coupon->refresh()->image_path, $storeId));
        Storage::disk('public')->assertExists($rivalFile);
    }

    public function test_both_lists_show_the_thumbnail_and_export_carries_the_path(): void
    {
        $coupon = $this->makeCoupon(['code' => 'THUMB10']);
        app(SaveCouponImageAction::class)->handle(
            (int) $this->store->id, $coupon, UploadedFile::fake()->image('t.jpg', 1200, 600),
        );
        $coupon->refresh();

        Livewire::actingAs($this->owner)->test(CouponList::class)
            ->assertSee($coupon->imageUrl(), false)->assertSee('THUMB10 offer image');

        $csv = $this->csvFrom(Livewire::actingAs($this->owner)->test(CouponList::class)->call('export', 'csv'));
        $this->assertStringContainsString('Image path', $csv);
        $this->assertStringContainsString((string) $coupon->image_path, $csv);

        Livewire::actingAs($this->marketplaceAdmin)->test(SellerCouponList::class)
            ->assertSee($coupon->imageUrl(), false);

        // An import row cannot set the path: image_path is not fillable.
        $this->assertNotContains('image_path', (new Coupon)->getFillable());
    }
}
