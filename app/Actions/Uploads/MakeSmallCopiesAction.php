<?php

declare(strict_types=1);

namespace App\Actions\Uploads;

use App\Exceptions\PictureRefusedException;
use App\Pictures\SmallCopy;
use App\Pictures\SmallCopyMaker;
use App\Repositories\Contracts\SellerDocumentRepositoryContract;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Gives photos stored before small copies existed their copy.
 *
 * It walks the public upload folders, not the database, so a photo waiting for
 * approval gets one too. KYC papers of all types share a folder, so there the
 * database names the shop photographs; no other paper is ever opened.
 *
 * One photo is open at a time and an original is only ever read. A photo with
 * a copy is skipped, so it may be stopped and run again at any moment. Dry run: draws every copy to measure it, writes nothing.
 */
final class MakeSmallCopiesAction
{
    public function __construct(
        private readonly SmallCopyMaker $maker,
        private readonly SellerDocumentRepositoryContract $documents,
    ) {}

    /**
     * @param  int|null  $limit  stop after this many copies; null = all
     * @param  callable(string): void  $say  one line for each photo that failed
     * @return array{made: int, existing: int, small: int, failed: int, before: int, after: int}
     */
    public function handle(bool $dryRun, ?int $limit, callable $say): array
    {
        $stats = ['made' => 0, 'existing' => 0, 'small' => 0, 'failed' => 0, 'before' => 0, 'after' => 0];

        foreach ($this->originals() as [$disk, $path]) {
            if ($limit !== null && $stats['made'] >= $limit) {
                break;
            }

            if (SmallCopy::existing($path, $disk) !== null) {
                $stats['existing']++;

                continue;
            }

            try {
                $this->one($disk, $path, $dryRun, $stats);
            } catch (Throwable $e) {
                $stats['failed']++;
                $say("{$path}: no small copy, the full photo is shown. "
                    .($e instanceof PictureRefusedException ? $e->getMessage() : 'It could not be read or written.'));
            }
        }

        return $stats;
    }

    /** @return iterable<array{0: string, 1: string}> disk and path of every original there is */
    private function originals(): iterable
    {
        foreach (SmallCopy::originals() as $path) {
            yield ['public', $path];
        }

        foreach ($this->documents->shopPhotoPaths() as $path) {
            if (SmallCopy::purposeOf($path, 'local') !== null && Storage::disk('local')->exists($path)) {
                yield ['local', $path];
            }
        }
    }

    /** @param  array<string, int>  $stats */
    private function one(string $on, string $path, bool $dryRun, array &$stats): void
    {
        $disk = Storage::disk($on);
        $before = (int) $disk->size($path);
        $copy = $this->maker->fromFile($disk->path($path), SmallCopy::purposeOf($path, $on));

        if ($copy === null) {
            $stats['small']++;

            return;
        }

        if (! $dryRun) {
            if (! SmallCopy::save($path, $copy, $on)) {
                throw PictureRefusedException::unreadable();
            }

            // Deleted by its owner while the copy was drawn.
            if (! $disk->exists($path)) {
                $disk->delete(SmallCopy::with($path, $on));
            }
        }

        $stats['made']++;
        $stats['before'] += $before;
        $stats['after'] += $copy->size();
    }
}
