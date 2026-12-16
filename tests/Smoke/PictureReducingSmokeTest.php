<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Exceptions\PictureRefusedException;
use App\Pictures\DocumentStore;
use App\Pictures\MemoryBudget;
use App\Pictures\PictureInspector;
use App\Pictures\PicturePurpose;
use App\Pictures\PictureStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Smoke\Concerns\MakesPictures;
use Tests\TestCase;

/**
 * The shared picture service: whatever is uploaded, what is stored is upright,
 * in proportion, without camera details and under 1 MB.
 *
 *   php artisan test --filter=PictureReducingSmokeTest
 */
final class PictureReducingSmokeTest extends TestCase
{
    use MakesPictures;

    private const MB = 1_000_000;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
    }

    /** @return array{width: int, height: int, mime: string, bytes: string, path: string} what was stored */
    private function stored(UploadedFile $file, PicturePurpose $purpose = PicturePurpose::ItemPhoto): array
    {
        $path = app(PictureStore::class)->store($file, $purpose, 'public', 'products/1');
        $bytes = Storage::disk('public')->get($path);
        $size = getimagesizefromstring($bytes);

        $this->assertMatchesRegularExpression('#\Aproducts/1/[A-Za-z0-9]{40}\.(jpg|png|webp)\z#', $path);

        return ['width' => $size[0], 'height' => $size[1], 'mime' => $size['mime'], 'bytes' => $bytes, 'path' => $path];
    }

    private function refused(callable $work): string
    {
        try {
            $work();
        } catch (PictureRefusedException $e) {
            $this->assertSame([], Storage::disk('public')->allFiles(), 'A refused picture leaves no file.');

            return $e->getMessage();
        }

        $this->fail('The picture was accepted.');
    }

    /** @return array<string, array{0: string, 1: int, 2: string}> */
    public static function largePictures(): array
    {
        return ['jpg' => ['jpg', 95, 'image/jpeg'], 'png' => ['png', 1, 'image/jpeg'], 'webp' => ['webp', 95, 'image/webp']];
    }

    #[DataProvider('largePictures')]
    public function test_a_large_picture_ends_under_1_mb_in_proportion(string $format, int $quality, string $mime): void
    {
        $bytes = $this->bytesOf($this->detailed(2000, 1500), $format, $quality);
        $this->assertGreaterThan(self::MB, strlen($bytes));

        $stored = $this->stored($this->upload('photo.'.$format, $bytes));

        $this->assertLessThan(self::MB, strlen($stored['bytes']));
        $this->assertSame($mime, $stored['mime']);
        $this->assertLessThanOrEqual(1600, $stored['width']);
        $this->assertGreaterThan(500, $stored['width']);
        $this->assertEqualsWithDelta(4 / 3, $stored['width'] / $stored['height'], 0.01);
    }

    public function test_each_use_has_its_own_largest_size(): void
    {
        $file = fn (): UploadedFile => UploadedFile::fake()->image('plain.jpg', 3000, 1500);

        foreach ([[PicturePurpose::BannerDesktop, 1920], [PicturePurpose::BannerMobile, 1280], [PicturePurpose::BusinessLogo, 800],
            [PicturePurpose::StoreLogo, 800], [PicturePurpose::StoreCover, 1920], [PicturePurpose::Category, 1000],
            [PicturePurpose::Coupon, 1600], [PicturePurpose::ItemPhoto, 1600], [PicturePurpose::ReturnPhoto, 1600],
            [PicturePurpose::Document, 2400]] as [$purpose, $side]) {
            $stored = $this->stored($file(), $purpose);
            $this->assertSame([$side, intdiv($side, 2)], [$stored['width'], $stored['height']], $purpose->name);
        }
    }

    public function test_a_small_picture_keeps_its_size_and_type(): void
    {
        foreach (['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'] as $format => $mime) {
            $stored = $this->stored(UploadedFile::fake()->image('small.'.$format, 300, 200));
            $this->assertSame([300, 200, $mime], [$stored['width'], $stored['height'], $stored['mime']]);
        }
    }

    /** Held upright, a phone stores the picture on its side and only notes it. */
    public function test_a_phone_photo_is_turned_upright_and_loses_its_camera_details(): void
    {
        // Where the red corner (top left as stored) belongs after each orientation.
        $corners = [1 => 'top left', 2 => 'top right', 3 => 'bottom right', 4 => 'bottom left',
            5 => 'top left', 6 => 'top right', 7 => 'bottom right', 8 => 'bottom left'];

        foreach ($corners as $orientation => $corner) {
            $image = imagecreatetruecolor(400, 200);
            imagefill($image, 0, 0, 0xFFFFFF);
            imagefilledrectangle($image, 0, 0, 80, 40, 0xE00000);
            $bytes = $this->phonePhoto($image, $orientation, $orientation % 2 === 0 ? 'MM' : 'II');
            $stored = $this->stored($this->upload('phone.jpg', $bytes));

            $this->assertSame($orientation > 4 ? [200, 400] : [400, 200], [$stored['width'], $stored['height']], "orientation {$orientation}");
            $this->assertSame($corner, $this->redCorner($stored['bytes']), "orientation {$orientation}");
            $this->assertStringContainsString('GPS-', $bytes);
            $this->assertStringNotContainsString('GPS-', $stored['bytes']);
            $this->assertStringNotContainsString('Exif', $stored['bytes']);
        }
    }

    public function test_broken_camera_details_are_ignored(): void
    {
        $plain = $this->bytesOf(imagecreatetruecolor(60, 30), 'jpg');

        foreach (["Exif\0\0MM\0\x2A\xFF\xFF\xFF\xFF\0\0\0\0", "Exif\0\0II\x2A\0\x08\0\0\0\xFF\xFF", "Exif\0\0XX".str_repeat("\xFF", 20)] as $exif) {
            $stored = $this->stored($this->upload('odd.jpg', "\xFF\xD8\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($plain, 2)));
            $this->assertSame([60, 30], [$stored['width'], $stored['height']]);
        }
    }

    public function test_transparency_is_kept(): void
    {
        $logo = imagecreatetruecolor(1200, 600);
        imagealphablending($logo, false);
        imagesavealpha($logo, true);
        imagefill($logo, 0, 0, imagecolorallocatealpha($logo, 0, 0, 0, 127));
        imagefilledellipse($logo, 600, 300, 400, 400, 0x0055AA);

        foreach (['png', 'webp'] as $format) {
            $stored = $this->stored($this->upload('logo.'.$format, $this->bytesOf($logo, $format, $format === 'png' ? 6 : 90)), PicturePurpose::StoreLogo);
            $this->assertSame([800, 400, 'image/'.$format], [$stored['width'], $stored['height'], $stored['mime']]);
            $image = imagecreatefromstring($stored['bytes']);
            $this->assertSame(127, imagecolorat($image, 2, 2) >> 24, 'The corner stays see-through.');
            $this->assertSame(0, imagecolorat($image, 400, 200) >> 24);
        }

        // Too detailed for a PNG under 1 MB: a WebP, still transparent.
        $photo = $this->detailed(1600, 1200);
        imagealphablending($photo, false);
        imagefilledrectangle($photo, 800, 600, 1599, 1199, imagecolorallocatealpha($photo, 0, 0, 0, 127));
        imagesavealpha($photo, true);
        $stored = $this->stored($this->upload('cutout.png', $this->bytesOf($photo, 'png', 1)));
        $this->assertSame('image/webp', $stored['mime']);
        $this->assertLessThan(self::MB, strlen($stored['bytes']));
        $image = imagecreatefromstring($stored['bytes']);
        $this->assertSame(127, imagecolorat($image, $stored['width'] - 5, $stored['height'] - 5) >> 24);
    }

    public function test_a_fake_or_damaged_picture_is_refused(): void
    {
        $store = fn (string $name, string $bytes): string => $this->refused(fn () => $this->stored($this->upload($name, $bytes)));
        $jpg = $this->bytesOf($this->detailed(400, 300), 'jpg', 90);
        $png = $this->bytesOf($this->detailed(400, 300), 'png', 6);
        $webp = $this->bytesOf($this->detailed(400, 300), 'webp', 90);

        foreach (['<?php echo 1;', '', '<svg xmlns="http://www.w3.org/2000/svg"></svg>', "GIF89a\1\0\1\0\0\0\0;"] as $fake) {
            $this->assertStringContainsString('Upload a JPG, PNG or WebP picture.', $store('fake.jpg', $fake));
        }

        foreach (['cut.jpg' => $jpg, 'cut.png' => $png, 'cut.webp' => $webp] as $name => $bytes) {
            $this->assertStringContainsString('damaged or incomplete', $store($name, substr($bytes, 0, intdiv(strlen($bytes), 2))), $name);
        }
    }

    public function test_code_hidden_in_a_picture_is_not_stored(): void
    {
        $stored = $this->stored($this->upload('x.php.jpg', $this->bytesOf(imagecreatetruecolor(50, 50), 'jpg').'<?php system($_GET[0]);'));

        $this->assertStringNotContainsString('<?php', $stored['bytes']);
        $this->assertStringEndsWith('.jpg', $stored['path']);
    }

    /** A few bytes that claim a huge picture are refused from the header alone. */
    public function test_huge_dimensions_are_refused_before_the_picture_is_opened(): void
    {
        $before = memory_get_peak_usage(true);

        foreach ([[30000, 30000], [1, 60_000_000]] as [$width, $height]) {
            $message = $this->refused(fn () => $this->stored($this->upload('bomb.png', $this->pngClaiming($width, $height))));
            $this->assertStringContainsString("{$width} × {$height} px, which is too large to process", $message);
        }

        $this->assertLessThan(20 * 1024 * 1024, memory_get_peak_usage(true) - $before);
    }

    /** 128 MB takes a 12 MP phone photo, 256 MB a 48 MP one; with less it is refused politely. */
    public function test_the_memory_available_decides_what_is_accepted(): void
    {
        $check = function (int $megabytes, int $width, int $height): bool {
            $memory = new class($megabytes) extends MemoryBudget
            {
                public function __construct(private readonly int $megabytes) {}

                public function available(): ?int
                {
                    return ($this->megabytes - 30) * 1024 * 1024; // the application itself uses about 30
                }
            };
            $file = $this->upload('h.jpg', $this->jpgClaiming($width, $height));

            try {
                (new PictureInspector($memory))->inspect($file->getRealPath(), PicturePurpose::ItemPhoto);

                return true;
            } catch (PictureRefusedException) {
                return false;
            }
        };

        $this->assertTrue($check(128, 4000, 3000));
        $this->assertFalse($check(128, 8000, 6000));
        $this->assertTrue($check(256, 8000, 6000));
        $this->assertFalse($check(2048, 10000, 8000), '80 MP is over the fixed limit.');
    }

    public function test_a_server_without_the_format_says_so(): void
    {
        $inspector = new PictureInspector(new MemoryBudget, ['JPEG Support' => true, 'PNG Support' => true, 'WebP Support' => false]);
        $webp = UploadedFile::fake()->image('a.webp', 20, 20);
        $jpg = UploadedFile::fake()->image('a.jpg', 20, 20);

        $this->assertStringContainsString('cannot process WebP pictures', $this->refused(
            fn () => $inspector->inspect($webp->getRealPath(), PicturePurpose::ItemPhoto)));
        $this->assertStringContainsString('cannot process JPG pictures', $this->refused(
            fn () => (new PictureInspector(new MemoryBudget, []))->inspect($jpg->getRealPath(), PicturePurpose::ItemPhoto)));
    }

    public function test_a_pdf_is_kept_as_sent_and_a_photo_of_a_paper_is_reduced(): void
    {
        $documents = app(DocumentStore::class);
        $pdf = "%PDF-1.4\n".random_bytes(3000)."\n%%EOF";
        $kept = $documents->store($this->upload('../../my pan.pdf', $pdf), 'seller-documents/account-1');

        $this->assertSame($pdf, Storage::disk('local')->get($kept['path']));
        $this->assertSame(['my pan.pdf', 'application/pdf', strlen($pdf)], [$kept['original_name'], $kept['mime'], $kept['size_bytes']]);

        $scan = $documents->store($this->upload('aadhaar.png', $this->bytesOf($this->detailed(2600, 1300), 'png', 1)), 'seller-documents/account-1');
        $this->assertSame(['aadhaar.jpg', 'image/jpeg'], [$scan['original_name'], $scan['mime']]);
        $this->assertSame(Storage::disk('local')->size($scan['path']), $scan['size_bytes']);
        $this->assertLessThan(self::MB, $scan['size_bytes']);
        $this->assertGreaterThan(1200, getimagesize(Storage::disk('local')->path($scan['path']))[0]);

        $this->expectExceptionMessage('A PDF must be 4 MB or smaller.');
        $documents->store(UploadedFile::fake()->create('big.pdf', 4097, 'application/pdf'), 'seller-documents/account-1');
    }

    private function redCorner(string $bytes): string
    {
        $image = imagecreatefromstring($bytes);
        $right = imagesx($image) - 8;
        $bottom = imagesy($image) - 8;

        foreach (['top left' => [8, 8], 'top right' => [$right, 8], 'bottom left' => [8, $bottom], 'bottom right' => [$right, $bottom]] as $name => [$x, $y]) {
            $pixel = imagecolorat($image, $x, $y);

            if (($pixel >> 16 & 0xFF) > 150 && ($pixel & 0xFF) < 90) {
                return $name;
            }
        }

        return 'none';
    }
}
