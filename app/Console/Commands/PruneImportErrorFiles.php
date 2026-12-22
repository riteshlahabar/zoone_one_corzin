<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Livewire\Crud\Import\ImportErrorFile;
use Illuminate\Console\Command;

/** An import error file is help for the next upload, not a record: kept for a day. Nightly, in routes/console.php. */
final class PruneImportErrorFiles extends Command
{
    protected $signature = 'import-errors:prune';

    protected $description = 'Delete import error files older than a day';

    public function handle(ImportErrorFile $files): int
    {
        $this->info("Pruned {$files->prune()} import error file(s).");

        return self::SUCCESS;
    }
}
