<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\ItemImage;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\MakesCoupons;
use Tests\TestCase;

/**
 * `uploads:migrate-public`: files move from the old storage/app/public
 * folder into public/uploads/<type>/, path columns follow (items/ →
 * products/ or services/), dry run writes nothing, a second run does
 * nothing, and unsafe or missing paths are left alone.
 *
 *   php artisan test --testsuite=Smoke --filter=MigratePublicUploadsSmokeTest
 */
final class MigratePublicUploadsSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use MakesCoupons;
    use RefreshDatabase;

    private string $old;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);
        $this->old = storage_path('framework/testing/old-public-'.getmypid());
        (new Filesystem)->deleteDirectory($this->old);
        $this->buildBasketFixture('migrate-uploads');
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->old);

        parent::tearDown();
    }

    public function test_files_move_paths_update_and_a_second_run_does_nothing(): void
    {
        $sid = (int) $this->store->id;
        $product = $this->makePublishedItem('Rice');
        $service = $this->makePublishedItem('Cleaning');
        DB::table('items')->where('id', $service->id)->update(['kind' => 'service']);
        $offer = 'offers/'.$sid.'/offer-'.str_repeat('b', 24).'.png';
        $coupon = $this->makeCoupon();

        $rows = [
            ['items', $product->id, 'image_path', "items/{$sid}/Prod1.jpg"],
            ['items', $service->id, 'image_path', "items/{$sid}/Serv1.png"],
            ['sellers', $sid, 'logo_path', "stores/{$sid}/logo-abc.png"],
            ['sellers', $sid, 'cover_path', "stores/{$sid}/cover-abc.png"],
            ['categories', $this->category->id, 'image_path', 'categories/Cat1.png'],
            ['super_categories', $this->category->super_category_id, 'image_path', 'super-categories/Sup1.webp'],
            ['coupons', $coupon->id, 'image_path', $offer],
        ];
        foreach ($rows as [$table, $id, $column, $path]) {
            DB::table($table)->where('id', $id)->update([$column => $path]);
            $this->putOld($path);
        }
        $gallery = ItemImage::query()->create(['item_id' => $product->id, 'path' => "items/{$sid}/Prod2.webp", 'position' => 1]);
        $this->putOld("items/{$sid}/Prod2.webp");
        $banner = DB::table('home_banners')->insertGetId(['image_path' => 'banners/0abc.jpg', 'created_at' => now(), 'updated_at' => now()]);
        $this->putOld('banners/0abc.jpg');
        // Unsafe and missing rows are left alone.
        $evil = ItemImage::query()->create(['item_id' => $product->id, 'path' => "items/{$sid}/../../.env", 'position' => 2]);
        $missing = ItemImage::query()->create(['item_id' => $product->id, 'path' => "items/{$sid}/Gone1.jpg", 'position' => 3]);

        $this->artisan('uploads:migrate-public', ['--from' => $this->old, '--dry-run' => true])
            ->expectsOutputToContain('[dry run] Moved 9 file(s), updated 3 path(s); 1 missing, 1 not ours')
            ->assertSuccessful();
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame("items/{$sid}/Prod1.jpg", $product->refresh()->image_path);

        $this->artisan('uploads:migrate-public', ['--from' => $this->old])
            ->expectsOutputToContain('Moved 9 file(s), updated 3 path(s); 1 missing, 1 not ours')
            ->assertSuccessful();

        $this->assertSame("products/{$sid}/Prod1.jpg", $product->refresh()->image_path);
        $this->assertSame("services/{$sid}/Serv1.png", $service->refresh()->image_path);
        $this->assertSame("products/{$sid}/Prod2.webp", $gallery->refresh()->path);
        $this->assertSame("items/{$sid}/../../.env", $evil->refresh()->path);
        $this->assertSame("items/{$sid}/Gone1.jpg", $missing->refresh()->path);

        $expected = ["products/{$sid}/Prod1.jpg", "products/{$sid}/Prod2.webp", "services/{$sid}/Serv1.png",
            "stores/{$sid}/logo-abc.png", "stores/{$sid}/cover-abc.png", 'categories/Cat1.png',
            'super-categories/Sup1.webp', 'banners/0abc.jpg', $offer];
        foreach ($expected as $path) {
            Storage::disk('public')->assertExists($path);
        }
        $this->assertSame([], (new Filesystem)->allFiles($this->old), 'Moved files leave the old folder.');
        $this->assertSame('banners/0abc.jpg', DB::table('home_banners')->where('id', $banner)->value('image_path'));

        $this->artisan('uploads:migrate-public', ['--from' => $this->old])
            ->expectsOutputToContain('Moved 0 file(s), updated 0 path(s); 1 missing, 1 not ours')
            ->assertSuccessful();
    }

    public function test_no_old_folder_means_nothing_to_do(): void
    {
        $this->artisan('uploads:migrate-public', ['--from' => $this->old])
            ->expectsOutputToContain('Nothing to move')
            ->assertSuccessful();
    }

    private function putOld(string $path): void
    {
        $file = $this->old.'/'.$path;
        (new Filesystem)->ensureDirectoryExists(dirname($file));
        file_put_contents($file, 'img:'.$path);
    }
}
