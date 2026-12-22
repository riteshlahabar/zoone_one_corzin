<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Exceptions\PictureRefusedException;
use App\Pictures\PicturePurpose;
use App\Pictures\PictureStore;
use App\Pictures\SmallCopy;
use App\Support\BannerImagePath;
use App\Support\CategoryImageUrl;
use App\Support\ItemPhotoUrl;
use App\Support\PlacePhotoUrl;
use App\Support\StoreImagePath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Smoke\Concerns\MakesPictures;
use Tests\TestCase;

/**
 * The small copy kept beside each public photo. The command also asks the
 * database for shop photographs (StoreShopPhotoSmokeTest).
 *
 *   php artisan test --filter=SmallPhotoCopiesSmokeTest
 */
final class SmallPhotoCopiesSmokeTest extends TestCase
{
    use MakesPictures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
    }

    private function stored(string $bytes, string $name = 'a.jpg', PicturePurpose $purpose = PicturePurpose::ItemPhoto, string $folder = 'products/5'): string
    {
        return app(PictureStore::class)->store($this->upload($name, $bytes), $purpose, 'public', $folder);
    }

    /** @return array{0: int, 1: int} */
    private function sizeOf(?string $path): array
    {
        return array_slice((array) getimagesize(Storage::disk('public')->path((string) $path)), 0, 2);
    }

    public function test_an_upload_keeps_the_full_photo_and_a_smaller_copy(): void
    {
        $path = $this->stored($this->bytesOf($this->detailed(2000, 1000), 'jpg', 85));
        $copy = SmallCopy::existing($path);

        $this->assertSame([1600, 800], $this->sizeOf($path));
        $this->assertSame([600, 300], $this->sizeOf($copy));
        $this->assertLessThan(Storage::disk('public')->size($path), Storage::disk('public')->size((string) $copy));
        $this->assertSame(Storage::disk('public')->url((string) $copy), ItemPhotoUrl::small($path));
        $this->assertSame(Storage::disk('public')->url($path), ItemPhotoUrl::for($path));

        Storage::disk('public')->delete((string) $copy);
        $this->assertSame(ItemPhotoUrl::for($path), ItemPhotoUrl::small($path), 'Without a copy the full photo is served.');
    }

    public function test_a_turned_photo_a_transparent_one_and_a_tiny_one(): void
    {
        $turned = $this->stored($this->phonePhoto($this->detailed(1600, 800), 6));
        $this->assertSame([300, 600], $this->sizeOf(SmallCopy::existing($turned)));

        $glass = $this->detailed(900, 900);
        imagealphablending($glass, false);
        imagefilledrectangle($glass, 0, 0, 449, 899, 0x7F000000);
        imagesavealpha($glass, true);
        $copy = (string) SmallCopy::existing($this->stored($this->bytesOf($glass, 'png', 6), 'a.png'));
        $image = imagecreatefromstring((string) Storage::disk('public')->get($copy));
        $this->assertSame(127, imagecolorat($image, 5, 300) >> 24);
        $this->assertSame(0, imagecolorat($image, 590, 300) >> 24);

        $tiny = $this->stored($this->bytesOf(imagecreatetruecolor(60, 60), 'jpg'));
        $this->assertNull(SmallCopy::existing($tiny));
        $this->assertSame([60, 60], $this->sizeOf($tiny));
    }

    public function test_private_pictures_and_refused_ones_get_no_copy(): void
    {
        $bytes = $this->bytesOf($this->detailed(1800, 900), 'jpg', 85);
        app(PictureStore::class)->store($this->upload('a.jpg', $bytes), PicturePurpose::ReturnPhoto, 'local', 'refund-photos/1');
        app(PictureStore::class)->store($this->upload('a.jpg', $bytes), PicturePurpose::Document, 'local', 'seller-documents/account-1');
        $this->assertCount(2, Storage::disk('local')->allFiles());

        try {
            $this->stored(substr($bytes, 0, 50_000));
            $this->fail('A damaged picture was accepted.');
        } catch (PictureRefusedException) {
            $this->assertSame([], Storage::disk('public')->allFiles());
        }
    }

    public function test_names_come_only_from_our_own_paths_and_a_copy_is_never_an_original(): void
    {
        $this->assertSame(
            ['stores/5/logo-ab12.png', 'stores/5/logo-ab12.small.webp', 'stores/5/logo-ab12.small.jpg', 'stores/5/logo-ab12.small.png'],
            SmallCopy::with('stores/5/logo-ab12.png'),
        );

        foreach (['../../.env', 'products/5/../a.jpg', "products/5/a.jpg\n", 'products/a.jpg', 'products/5/a.php', 'https://x.test/a.jpg',
            'seller-documents/account-1/a.jpg', 'refund-photos/1/a.jpg', 'products/5/a.small.webp'] as $path) {
            $this->assertNull(SmallCopy::purposeOf($path), $path);
            $this->assertSame([$path], SmallCopy::with($path), $path);
        }

        // The private disk: a KYC paper's own path only, never a store's FSSAI paper or anything else there.
        $this->assertSame(PicturePurpose::ShopPhoto, SmallCopy::purposeOf('seller-documents/account-1/a.jpg', 'local'));
        foreach (['seller-documents/account-1/../../a.jpg', 'seller-documents/store-1/a.jpg', 'seller-documents/account-1/a.pdf',
            'seller-documents/account-1/a.small.webp', 'refund-photos/1/a.jpg', 'branding/a.png'] as $path) {
            $this->assertNull(SmallCopy::purposeOf($path, 'local'), $path);
        }

        $this->assertFalse(ItemPhotoUrl::isStored('products/5/a.small.webp'));
        $this->assertFalse(CategoryImageUrl::isStored('categories/a.small.webp'));
        $this->assertFalse(BannerImagePath::isSafe('banners/a.small.webp'));
        $this->assertFalse(PlacePhotoUrl::isSafe('places/a.small.webp'));
        $this->assertFalse(StoreImagePath::isSafe('stores/5/logo-a.small.webp', 5));
        $this->assertNull(ItemPhotoUrl::small('javascript:alert(1)'));
    }

    public function test_the_command_makes_missing_copies_once_and_leaves_originals_alone(): void
    {
        $disk = Storage::disk('public');
        $photo = $this->bytesOf($this->detailed(1500, 1000), 'jpg', 80);
        // Large in pixels, light in bytes: it still gets a copy.
        $plain = $this->bytesOf(imagecreatetruecolor(1920, 1080), 'jpg');
        foreach (['products/5/a.jpg' => $photo, 'products/6/b.jpg' => $photo, 'banners/c.jpg' => $plain, 'products/5/bad.jpg' => substr($photo, 0, 20_000), 'other/d.jpg' => $photo] as $path => $bytes) {
            $disk->put($path, $bytes);
        }
        $before = $disk->allFiles();

        $this->artisan('pictures:make-small', ['--dry-run' => true])->expectsOutputToContain('[dry run] 3 small copies would be made')->assertFailed();
        $this->assertSame($before, $disk->allFiles());

        $this->artisan('pictures:make-small', ['--limit' => 1])->expectsOutputToContain('1 small copy made');
        $this->artisan('pictures:make-small')->expectsOutputToContain('2 small copies made')->assertFailed();
        $this->artisan('pictures:make-small')->expectsOutputToContain('0 small copies made')->assertFailed();

        $this->assertNotNull(SmallCopy::existing('products/5/a.jpg'));
        $this->assertNotNull(SmallCopy::existing('banners/c.jpg'));
        $this->assertNull(SmallCopy::existing('products/5/bad.jpg'));
        $this->assertCount(count($before) + 3, $disk->allFiles());
        $this->assertSame($photo, $disk->get('products/5/a.jpg'));
        $this->artisan('pictures:make-small', ['--limit' => 'x'])->assertExitCode(2);
    }
}
