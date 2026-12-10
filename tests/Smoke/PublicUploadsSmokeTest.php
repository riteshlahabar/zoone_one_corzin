<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\ItemKind;
use App\Support\BannerImagePath;
use App\Support\CategoryImageUrl;
use App\Support\ItemPhotoUrl;
use App\Support\OfferImagePath;
use App\Support\StoreImagePath;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Public images live in public/uploads/<type>/ (no storage:link): the disk
 * config, folder auto-creation, the script-blocking .htaccess, /uploads/
 * URLs from every helper, refusal of unsafe paths, and private disks that
 * stay outside the web root.
 *
 *   php artisan test --testsuite=Smoke --filter=PublicUploadsSmokeTest
 */
final class PublicUploadsSmokeTest extends TestCase
{
    public function test_the_public_disk_is_public_uploads_and_no_storage_link_is_configured(): void
    {
        $this->assertSame(public_path('uploads'), config('filesystems.disks.public.root'));
        $this->assertStringEndsWith('/uploads', (string) config('filesystems.disks.public.url'));
        $this->assertSame('public', config('filesystems.disks.public.visibility'));
        $this->assertSame([], config('filesystems.links'));
    }

    public function test_private_files_stay_outside_the_web_root(): void
    {
        $private = (string) config('filesystems.disks.local.root');

        $this->assertSame(storage_path('app/private'), $private);
        $this->assertStringStartsNotWith(public_path(), $private);
    }

    public function test_a_type_subfolder_is_created_on_first_write(): void
    {
        $folder = 'smoke-'.Str::lower(Str::random(10));

        try {
            Storage::disk('public')->put("{$folder}/7/a.png", 'x');
            $this->assertFileExists(public_path("uploads/{$folder}/7/a.png"));
        } finally {
            Storage::disk('public')->deleteDirectory($folder);
        }

        $this->assertDirectoryDoesNotExist(public_path("uploads/{$folder}"));
    }

    public function test_the_uploads_folder_blocks_scripts_and_is_kept_out_of_git(): void
    {
        $htaccess = (string) file_get_contents(public_path('uploads/.htaccess'));

        $this->assertStringContainsString('php_flag engine off', $htaccess);
        $this->assertStringContainsString('RemoveHandler .php', $htaccess);
        $this->assertStringContainsString('Require all denied', $htaccess);
        $this->assertStringContainsString('X-Content-Type-Options "nosniff"', $htaccess);

        $ignore = (string) file_get_contents(public_path('uploads/.gitignore'));
        $this->assertStringContainsString("*\n", $ignore);
        $this->assertStringContainsString('!.gitignore', $ignore);
    }

    public function test_helpers_build_uploads_urls_for_their_own_folders(): void
    {
        $base = rtrim((string) config('filesystems.disks.public.url'), '/').'/';

        $this->assertSame($base.'products/4/Ab1.jpg', ItemPhotoUrl::for('products/4/Ab1.jpg'));
        $this->assertSame($base.'services/4/Ab1.webp', ItemPhotoUrl::for('services/4/Ab1.webp'));
        $this->assertSame($base.'categories/C1.png', CategoryImageUrl::for('categories/C1.png'));
        $this->assertSame($base.'super-categories/S1.png', CategoryImageUrl::for('super-categories/S1.png'));
        $this->assertSame($base.'stores/4/logo-abc123.png', StoreImagePath::url('stores/4/logo-abc123.png', 4));
        $this->assertSame($base.'banners/0a1b.jpg', BannerImagePath::urlOrPlaceholder('banners/0a1b.jpg'));
        $offer = 'offers/4/offer-'.str_repeat('a', 24).'.png';
        $this->assertSame($base.$offer, OfferImagePath::url($offer, 4));

        $this->assertSame('products/4', ItemPhotoUrl::folderFor(4));
        $this->assertSame('services/4', ItemPhotoUrl::folderFor(4, ItemKind::Service));
    }

    public function test_helpers_refuse_unsafe_or_foreign_paths(): void
    {
        foreach (['items/4/Ab1.jpg', 'products/4/../x.jpg', 'products/4/a.php', 'products/x/a.jpg', 'uploads/products/4/a.jpg'] as $bad) {
            $this->assertNull(ItemPhotoUrl::for($bad), $bad);
        }

        $this->assertFalse(ItemPhotoUrl::isStored('products/5/Ab1.jpg', 4), 'Another store\'s folder.');
        $this->assertNull(CategoryImageUrl::for('categories/../x.png'));

        foreach (['stores/5/logo-abc.png', 'stores/4/../5/logo-abc.png', 'stores/4/logo-abc.php', 'stores/4/x.png', 'https://evil.test/a.png'] as $bad) {
            $this->assertNull(StoreImagePath::url($bad, 4), $bad);
        }

        $placeholder = asset(BannerImagePath::PLACEHOLDER);
        foreach (['banners/../.env', 'banners/a.svg', 'products/1/a.jpg', 'https://evil.test/a.png', ''] as $bad) {
            $this->assertSame($placeholder, BannerImagePath::urlOrPlaceholder($bad), $bad);
        }
    }
}
