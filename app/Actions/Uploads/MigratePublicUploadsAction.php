<?php

declare(strict_types=1);

namespace App\Actions\Uploads;

use App\Repositories\Contracts\UploadPathRepositoryContract;
use App\Support\Uploads\LegacyUploadPath;
use Illuminate\Contracts\Filesystem\Filesystem;
use RuntimeException;

/**
 * One-time move of public images from storage/app/public into public/uploads,
 * rewriting each path column to the new folder scheme.
 *
 * Idempotent: a row whose file is already at its new path is only
 * re-pointed (if needed); a second run finds nothing to do. A file is
 * deleted from the old folder only after it is written to the new one, and
 * a row is re-pointed only when its file is really at the new path. Rows
 * with an unrecognised or missing file are counted and left untouched.
 * Dry run: counts what would happen, writes nothing. The old folder is from
 * before small copies: `pictures:make-small` adds them afterwards.
 */
final class MigratePublicUploadsAction
{
    public const CHUNK = 200;

    public function __construct(private readonly UploadPathRepositoryContract $paths) {}

    /** @return array{moved: int, updated: int, missing: int, skipped: int} */
    public function handle(Filesystem $from, Filesystem $to, bool $dryRun = false): array
    {
        $stats = ['moved' => 0, 'updated' => 0, 'missing' => 0, 'skipped' => 0];

        foreach (UploadPathRepositoryContract::TARGETS as $target) {
            $this->paths->eachChunk($target, self::CHUNK, function ($rows) use ($target, $from, $to, $dryRun, &$stats): void {
                foreach ($rows as $row) {
                    $this->migrateRow($target, $row, $from, $to, $dryRun, $stats);
                }
            });
        }

        return $stats;
    }

    /** @param  array<string, int>  $stats */
    private function migrateRow(string $target, object $row, Filesystem $from, Filesystem $to, bool $dryRun, array &$stats): void
    {
        $old = (string) $row->path;
        $new = LegacyUploadPath::target($target, $old, isset($row->owner_id) ? (int) $row->owner_id : null, $row->item_kind ?? null);

        if ($new === null) {
            $stats['skipped']++;

            return;
        }

        if (! $to->exists($new)) {
            if (! $from->exists($old)) {
                $stats['missing']++;

                return;
            }

            if (! $dryRun) {
                $this->move($from, $old, $to, $new);
            }

            $stats['moved']++;
        }

        if ($new !== $old) {
            if (! $dryRun) {
                $this->paths->updatePath($target, (int) $row->id, $new);
            }

            $stats['updated']++;
        }
    }

    private function move(Filesystem $from, string $old, Filesystem $to, string $new): void
    {
        $stream = $from->readStream($old);

        if ($stream === null || ! $to->writeStream($new, $stream)) {
            throw new RuntimeException("Could not copy [{$old}] to [{$new}].");
        }

        if (is_resource($stream)) {
            fclose($stream);
        }

        $from->delete($old);
    }
}
