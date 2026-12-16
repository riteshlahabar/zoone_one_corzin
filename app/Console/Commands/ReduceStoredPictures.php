<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Uploads\ReduceStoredPicturesAction;
use Illuminate\Console\Command;

/**
 * Run by hand only, never scheduled or part of a deployment. Back up the
 * uploads and the database first, and start with --dry-run.
 */
final class ReduceStoredPictures extends Command
{
    protected $signature = 'pictures:reduce-stored
        {--dry-run : Only report what would change}
        {--force : Do not ask for confirmation}';

    protected $description = 'Reduce pictures stored before the 1 MB rule (by hand only; safe to repeat)';

    public function handle(ReduceStoredPicturesAction $reduce): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if (! $dryRun && ! $this->option('force')
            && ! $this->confirm('This replaces stored pictures over 1 MB with smaller copies. Have you backed up the uploads and the database?')) {
            $this->info('Nothing changed.');

            return self::SUCCESS;
        }

        $stats = $reduce->handle($dryRun, fn (string $line) => $this->line($line));

        $this->info(sprintf(
            '%s%d picture(s) %s, %.1f MB to %.1f MB; %d already small, %d missing, %d not ours, %d could not be reduced.',
            $dryRun ? '[dry run] ' : '', $stats['reduced'], $dryRun ? 'would be reduced' : 'reduced',
            $stats['before'] / 1048576, $stats['after'] / 1048576,
            $stats['small'], $stats['missing'], $stats['skipped'], $stats['failed'],
        ));

        return $stats['failed'] === 0 ? self::SUCCESS : self::FAILURE;
    }
}
