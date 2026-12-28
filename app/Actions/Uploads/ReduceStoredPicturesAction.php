<?php

declare(strict_types=1);

namespace App\Actions\Uploads;

use App\Exceptions\PictureRefusedException;
use App\Pictures\PictureEncoder;
use App\Pictures\PicturePurpose;
use App\Pictures\PictureReducer;
use App\Pictures\PictureStore;
use App\Pictures\ReducedPicture;
use App\Pictures\SmallCopy;
use App\Repositories\Contracts\StoredPictureRepositoryContract;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Reduces pictures stored before the 1 MB rule.
 *
 * For each one over the limit: the smaller copy is written under a new name
 * and read back; only when it is right do the rows point at it, and only when
 * no row uses the original any more is that deleted. Stopping at any moment
 * leaves every row with a working picture, and a second run carries on (what
 * is already under the limit is skipped). PDFs, web addresses and favicons
 * are never touched. Dry run: measures everything, writes nothing.
 */
final class ReduceStoredPicturesAction
{
    private const CHUNK = 100;

    /** Our own folders and random names only: no `..`, no absolute path, no URL. */
    private const OURS = '#\A[a-z-]+(?:/[a-z0-9-]+)?/((?:offer-|logo-|cover-)?)[A-Za-z0-9]{1,100}\.(?:jpe?g|png|webp)\z#';

    public function __construct(
        private readonly StoredPictureRepositoryContract $rows,
        private readonly PictureReducer $reducer,
        private readonly PictureStore $pictures,
    ) {}

    /**
     * @param  callable(string): void  $say  one line for each picture reduced or refused
     * @return array{reduced: int, small: int, missing: int, skipped: int, failed: int, before: int, after: int}
     */
    public function handle(bool $dryRun, callable $say): array
    {
        $stats = ['reduced' => 0, 'small' => 0, 'missing' => 0, 'skipped' => 0, 'failed' => 0, 'before' => 0, 'after' => 0];

        foreach ($this->rows->targets() as $target) {
            $paths = [];
            $this->rows->eachChunk($target, self::CHUNK, function ($rows) use (&$paths): void {
                foreach ($rows as $row) {
                    $paths[(string) $row->path] = true;
                }
            });

            foreach (array_keys($paths) as $path) {
                $this->one($target, (string) $path, $dryRun, $say, $stats);
            }
        }

        if (! $dryRun) {
            $this->rows->forgetCached();
        }

        return $stats;
    }

    /** @param  array<string, int>  $stats */
    private function one(string $target, string $path, bool $dryRun, callable $say, array &$stats): void
    {
        if (preg_match(self::OURS, $path, $match) !== 1) {
            $stats['skipped']++;

            return;
        }

        $disk = Storage::disk($this->diskOf($target));

        if (! $disk->exists($path)) {
            $stats['missing']++;

            return;
        }

        $before = $disk->size($path);

        if ($before <= PictureEncoder::MAX_BYTES) {
            $stats['small']++;

            return;
        }

        try {
            $picture = $this->reducer->reduce($disk->path($path), $this->purposeOf($target, $path));

            if (! $dryRun) {
                $this->swap($target, $disk, $path, $match[1], $picture);
            }
        } catch (PictureRefusedException|RuntimeException $e) {
            $stats['failed']++;
            $say("{$path}: left as it is. {$e->getMessage()}");

            return;
        }

        $stats['reduced']++;
        $stats['before'] += $before;
        $stats['after'] += $picture->size();
        $say(sprintf('%s: %d KB to %d KB (%d x %d px)', $path, $before / 1024, $picture->size() / 1024, $picture->width, $picture->height));
    }

    private function swap(string $target, Filesystem $disk, string $old, string $prefix, ReducedPicture $picture): void
    {
        // The same shape of name the upload Actions write, so the URL helpers accept it.
        $name = $prefix === '' ? Str::random(40) : $prefix.bin2hex(random_bytes(12));
        $on = $this->diskOf($target);
        $new = $this->pictures->write($picture, $on, dirname($old), $name);

        if (! $this->isRight($disk->path($new), $picture)) {
            $disk->delete(SmallCopy::with($new, $on));

            throw new RuntimeException('The smaller copy could not be verified.');
        }

        if ($this->rows->repoint($target, $old, $new, $picture) === 0) {
            // Replaced by someone while this ran.
            $disk->delete(SmallCopy::with($new, $on));

            return;
        }

        if (! $this->rows->isUsed($old)) {
            $disk->delete(SmallCopy::with($old, $on));
        }
    }

    private function isRight(string $file, ReducedPicture $picture): bool
    {
        $size = @getimagesize($file);

        return is_array($size) && [$size[0], $size[1]] === [$picture->width, $picture->height]
            && hash_file('sha256', $file) === hash('sha256', $picture->bytes);
    }

    private function diskOf(string $target): string
    {
        return in_array($target, ['business_settings.logo_path', 'business_settings.footer_logo_path', 'refund_requests.photo_path', 'seller_documents.path'], true)
            ? 'local' : 'public';
    }

    private function purposeOf(string $target, string $path): PicturePurpose
    {
        return match ($target) {
            'categories.image_path' => PicturePurpose::Category,
            'coupons.image_path' => PicturePurpose::Coupon,
            'home_banners.image_path', 'page_banners.image_path' => PicturePurpose::BannerDesktop,
            'home_banners.mobile_image_path', 'page_banners.mobile_image_path' => PicturePurpose::BannerMobile,
            'sellers.logo_path' => PicturePurpose::StoreLogo,
            'sellers.cover_path' => PicturePurpose::StoreCover,
            'business_settings.logo_path', 'business_settings.footer_logo_path' => PicturePurpose::BusinessLogo,
            'refund_requests.photo_path' => PicturePurpose::ReturnPhoto,
            // Only a shop photograph has a copy, and its new file gets one again.
            'seller_documents.path' => SmallCopy::existing($path, 'local') === null ? PicturePurpose::Document : PicturePurpose::ShopPhoto,
            default => PicturePurpose::ItemPhoto,
        };
    }
}
