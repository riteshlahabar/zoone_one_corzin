<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Uploads\MakeSmallCopiesAction;
use Illuminate\Console\Command;

/**
 * Run by hand once after small copies are deployed (new uploads get theirs at
 * once). Originals are never changed, so it needs no backup.
 */
final class MakeSmallCopies extends Command
{
    protected $signature = 'pictures:make-small
        {--dry-run : Only report what would be made}
        {--limit= : Stop after this many copies; run it again for the rest}';

    protected $description = 'Make the small copies of public photos and shop photographs that lists and cards show (safe to repeat)';

    public function handle(MakeSmallCopiesAction $make): int
    {
        $limit = $this->option('limit');

        if ($limit !== null && (! ctype_digit((string) $limit) || (int) $limit < 1)) {
            $this->error('--limit must be a whole number, 1 or more.');

            return self::INVALID;
        }

        $dryRun = (bool) $this->option('dry-run');
        $stats = $make->handle($dryRun, $limit === null ? null : (int) $limit, fn (string $line) => $this->warn($line));

        $this->info(sprintf(
            '%s%d small cop%s %s: %.1f MB of photos shown as %.1f MB in lists (%.1f MB less to load, %.1f MB more disk).',
            $dryRun ? '[dry run] ' : '', $stats['made'], $stats['made'] === 1 ? 'y' : 'ies', $dryRun ? 'would be made' : 'made',
            $stats['before'] / 1048576, $stats['after'] / 1048576,
            ($stats['before'] - $stats['after']) / 1048576, $stats['after'] / 1048576,
        ));
        $this->info("{$stats['existing']} already had one, {$stats['small']} small as they are, {$stats['failed']} could not be made.");

        return $stats['failed'] === 0 ? self::SUCCESS : self::FAILURE;
    }
}
