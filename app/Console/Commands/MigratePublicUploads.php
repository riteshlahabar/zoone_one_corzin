<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Uploads\MigratePublicUploadsAction;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Run once after deploying the public/uploads change: moves product, service,
 * store, category, banner and offer images out of storage/app/public into
 * public/uploads/<type>/ and updates the path columns. Safe to re-run.
 * Private files (KYC, refund photos, business logo) are never touched.
 */
final class MigratePublicUploads extends Command
{
    protected $signature = 'uploads:migrate-public
        {--dry-run : Only report what would move}
        {--from= : Old public disk folder (default storage/app/public)}';

    protected $description = 'Move public images from storage/app/public into public/uploads and update DB paths';

    public function handle(MigratePublicUploadsAction $migrate): int
    {
        $root = (string) ($this->option('from') ?: storage_path('app/public'));

        if (! is_dir($root)) {
            $this->info("Nothing to move: {$root} does not exist.");

            return self::SUCCESS;
        }

        $dryRun = (bool) $this->option('dry-run');
        $from = Storage::build(['driver' => 'local', 'root' => $root, 'throw' => false]);

        $stats = $migrate->handle($from, Storage::disk('public'), $dryRun);

        $this->info(($dryRun ? '[dry run] ' : '')
            ."Moved {$stats['moved']} file(s), updated {$stats['updated']} path(s); "
            ."{$stats['missing']} missing, {$stats['skipped']} not ours (left as is).");

        return self::SUCCESS;
    }
}
