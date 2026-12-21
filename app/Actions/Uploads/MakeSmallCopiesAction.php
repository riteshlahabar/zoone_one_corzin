<?php

declare(strict_types=1);

namespace App\Actions\Uploads;

use App\Exceptions\PictureRefusedException;
use App\Pictures\SmallCopy;
use App\Pictures\SmallCopyMaker;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Gives public photos stored before small copies existed their copy.
 *
 * It walks the upload folders, not the database, so a photo waiting for
 * approval gets one too. One photo is open at a time and an original is only
 * ever read. A photo with a copy is skipped, so it may be stopped and run
 * again at any moment. Dry run: draws every copy to measure it, writes nothing.
 */
final class MakeSmallCopiesAction
{
    public function __construct(private readonly SmallCopyMaker $maker) {}

    /**
     * @param  int|null  $limit  stop after this many copies; null = all
     * @param  callable(string): void  $say  one line for each photo that failed
     * @return array{made: int, existing: int, small: int, failed: int, before: int, after: int}
     */
    public function handle(bool $dryRun, ?int $limit, callable $say): array
    {
        $stats = ['made' => 0, 'existing' => 0, 'small' => 0, 'failed' => 0, 'before' => 0, 'after' => 0];

        foreach (SmallCopy::originals() as $path) {
            if ($limit !== null && $stats['made'] >= $limit) {
                break;
            }

            if (SmallCopy::existing($path) !== null) {
                $stats['existing']++;

                continue;
            }

            try {
                $this->one($path, $dryRun, $stats);
            } catch (Throwable $e) {
                $stats['failed']++;
                $say("{$path}: no small copy, the full photo is shown. "
                    .($e instanceof PictureRefusedException ? $e->getMessage() : 'It could not be read or written.'));
            }
        }

        return $stats;
    }

    /** @param  array<string, int>  $stats */
    private function one(string $path, bool $dryRun, array &$stats): void
    {
        $disk = Storage::disk('public');
        $before = (int) $disk->size($path);
        $copy = $this->maker->fromFile($disk->path($path), SmallCopy::purposeOf($path));

        if ($copy === null) {
            $stats['small']++;

            return;
        }

        if (! $dryRun) {
            if (! SmallCopy::save($path, $copy)) {
                throw PictureRefusedException::unreadable();
            }

            // Deleted by its owner while the copy was drawn.
            if (! $disk->exists($path)) {
                $disk->delete(SmallCopy::with($path));
            }
        }

        $stats['made']++;
        $stats['before'] += $before;
        $stats['after'] += $copy->size();
    }
}
