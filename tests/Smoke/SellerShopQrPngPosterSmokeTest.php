<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\BusinessSetting;
use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use App\ShopQr\PosterContent;
use chillerlan\QRCode\QRCode;
use GdImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\TestCase;

/**
 * The downloaded PNG is the branded poster, like the PDF: a portrait page
 * whose code still reads as the store's link, whatever the name or logo.
 *
 *   php artisan test --filter=SellerShopQrPngPosterSmokeTest
 */
final class SellerShopQrPngPosterSmokeTest extends TestCase
{
    use BuildsASellerStore, RefreshDatabase;

    /** Narrower than the poster's side margin, so ink here means text ran off. */
    private const EDGE = 90;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'https://www.zooneone.com/']);
        $this->buildApprovedStore('shop-qr-png');
    }

    public function test_the_png_is_a_portrait_poster_whose_code_opens_the_store(): void
    {
        $png = $this->downloadPng();
        [$width, $height] = getimagesizefromstring($png);

        $this->assertGreaterThanOrEqual(1200, $width);
        $this->assertGreaterThan($width, $height);
        $this->assertSame($this->publicUrl(), $this->decode($png));
        $this->assertEdgesAreBlank(imagecreatefromstring($png));
    }

    public function test_a_very_long_name_wraps_inside_the_page(): void
    {
        $this->store->forceFill(['store_name' => str_repeat('Supercalifragilistic', 12).' & Sons Dairy Wholesale Retail Mart'])->save();

        $png = $this->downloadPng();

        $this->assertSame($this->publicUrl(), $this->decode($png));
        $this->assertEdgesAreBlank(imagecreatefromstring($png));
    }

    public function test_an_unreadable_logo_prints_the_marketplace_name_instead(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('brand/logo.png', 'not a picture');
        BusinessSetting::query()->create(['business_name' => 'Test Bazaar', 'logo_path' => 'brand/logo.png']);
        app(BusinessSettingRepositoryContract::class)->forget();

        $png = $this->downloadPng();

        $this->assertSame($this->publicUrl(), $this->decode($png));
        $this->assertTrue($this->hasInkInTopBand(imagecreatefromstring($png)), 'The marketplace name is drawn at the top.');
    }

    public function test_a_long_name_steps_down_in_size_like_the_pdf(): void
    {
        $sizeFor = fn (int $length): int => (new PosterContent('M', str_repeat('a', $length), 'u', 'l'))->nameSize();

        $this->assertSame([36, 28, 22, 16], [$sizeFor(24), $sizeFor(45), $sizeFor(90), $sizeFor(91)]);
    }

    private function downloadPng(): string
    {
        return (string) $this->actingAs($this->owner)->get(route('seller.shop-qr.png'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->getContent();
    }

    private function assertEdgesAreBlank(GdImage $image): void
    {
        $width = imagesx($image);

        for ($y = 0; $y < imagesy($image); $y += 2) {
            foreach ([...range(0, self::EDGE - 1), ...range($width - self::EDGE, $width - 1)] as $x) {
                $this->assertSame(0xFFFFFF, imagecolorat($image, $x, $y) & 0xFFFFFF, "Ink at {$x},{$y}");
            }
        }
    }

    private function hasInkInTopBand(GdImage $image): bool
    {
        for ($y = 0; $y < (int) (imagesy($image) * 0.15); $y += 2) {
            for ($x = 0; $x < imagesx($image); $x += 2) {
                if ((imagecolorat($image, $x, $y) & 0xFF) < 128) {
                    return true;
                }
            }
        }

        return false;
    }

    private function publicUrl(): string
    {
        return 'https://www.zooneone.com/stores/'.$this->store->id;
    }

    private function decode(string $png): string
    {
        return (new QRCode)->readFromBlob($png)->data;
    }
}
