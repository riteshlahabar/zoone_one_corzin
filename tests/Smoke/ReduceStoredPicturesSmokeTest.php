<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\SellerDocumentType;
use App\Models\Item;
use App\Models\ItemImage;
use App\Models\SellerDocument;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\MakesPictures;
use Tests\TestCase;

/**
 * `pictures:reduce-stored`: pictures from before the 1 MB rule.
 *
 *   php artisan test --filter=ReduceStoredPicturesSmokeTest
 */
final class ReduceStoredPicturesSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use MakesPictures;
    use RefreshDatabase;

    private Item $item;

    private string $large;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
        $this->buildBasketFixture('reduce');
        $this->item = $this->makePublishedItem();
        $this->large = $this->bytesOf($this->detailed(1800, 900), 'png', 0);
    }

    private function putPhoto(string $name, string $bytes): string
    {
        $path = "products/{$this->store->id}/{$name}";
        Storage::disk('public')->put($path, $bytes);

        return $path;
    }

    public function test_it_reduces_large_pictures_and_repoints_every_row(): void
    {
        $large = $this->putPhoto('large.png', $this->large);
        $small = $this->putPhoto('small.jpg', $this->bytesOf(imagecreatetruecolor(50, 50), 'jpg'));
        $broken = $this->putPhoto('broken.png', substr($this->large, 0, 2_000_000));
        $this->item->forceFill(['image_path' => $large])->save();
        foreach ([$large, $small, $broken, 'https://example.com/a.jpg', '../../.env', "products/{$this->store->id}/gone.jpg"] as $position => $path) {
            ItemImage::query()->create(['item_id' => $this->item->id, 'path' => $path, 'position' => $position + 1]);
        }
        $logo = "stores/{$this->store->id}/logo-0123456789abcdef01234567.png";
        Storage::disk('public')->put($logo, $this->large);
        $this->store->forceFill(['logo_path' => $logo])->save();
        Storage::disk('local')->put('seller-documents/account-1/old.png', $this->large);
        $paper = SellerDocument::query()->create(['seller_account_id' => $this->store->seller_account_id, 'type' => SellerDocumentType::GstCertificate->value,
            'original_name' => 'gst.png', 'path' => 'seller-documents/account-1/old.png', 'mime' => 'image/png', 'size_bytes' => strlen($this->large)]);

        $files = Storage::disk('public')->allFiles();
        $this->artisan('pictures:reduce-stored', ['--dry-run' => true])->expectsOutputToContain('[dry run] 4 picture(s) would be reduced')->assertFailed();
        $this->assertSame($files, Storage::disk('public')->allFiles());
        $this->assertSame($large, $this->item->refresh()->image_path);

        $this->artisan('pictures:reduce-stored')->expectsConfirmation('This replaces stored pictures over 1 MB with smaller copies. Have you backed up the uploads and the database?', 'no')->assertSuccessful();
        $this->assertSame($files, Storage::disk('public')->allFiles());

        $this->artisan('pictures:reduce-stored', ['--force' => true])->expectsOutputToContain('damaged or incomplete')->assertFailed();

        $paths = ItemImage::query()->where('item_id', $this->item->id)->orderBy('position')->pluck('path');
        $new = [$this->item->refresh()->image_path, $paths[0], $this->store->refresh()->logo_path];
        foreach ($new as $path) {
            $this->assertLessThan(1_000_000, Storage::disk('public')->size($path));
        }
        $this->assertNotNull($this->store->logoUrl(), 'The new name has the shape the URL helper accepts.');
        $this->assertSame([$small, $broken, 'https://example.com/a.jpg', '../../.env'], $paths->slice(1, 4)->values()->all());
        Storage::disk('public')->assertExists([$small, $broken]);
        Storage::disk('public')->assertMissing([$large, $logo]);

        $paper->refresh();
        $this->assertSame(['gst.png', 'image/png', Storage::disk('local')->size($paper->path)], [$paper->original_name, $paper->mime, (int) $paper->size_bytes]);

        // Again: nothing left to do but the broken one.
        $this->artisan('pictures:reduce-stored', ['--force' => true])->expectsOutputToContain('0 picture(s) reduced')->assertFailed();
        $this->assertSame($new[0], $this->item->refresh()->image_path);
    }

    public function test_it_is_never_scheduled(): void
    {
        foreach (app(Schedule::class)->events() as $event) {
            $this->assertStringNotContainsString('pictures:', (string) $event->command);
        }
    }
}
