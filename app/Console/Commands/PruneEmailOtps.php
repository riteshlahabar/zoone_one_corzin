<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Repositories\Contracts\EmailOtpRepositoryContract;
use App\Repositories\Contracts\PhoneOtpRepositoryContract;
use Illuminate\Console\Command;

/**
 * Drops expired sign-in codes.
 *
 * Every code lives ten minutes and then matters to nobody, but a storefront
 * that signs people in this way writes one row per attempt — including every
 * row an attacker generates hammering the request form. Left alone the table
 * is the fastest-growing one in the schema and the only one with no business
 * reason to keep history.
 *
 * It is safe to run at any time and from any number of crons: an expired row
 * cannot be verified against, so deleting it takes nothing away. Scheduled
 * nightly in routes/console.php.
 */
final class PruneEmailOtps extends Command
{
    protected $signature = 'otp:prune';

    protected $description = 'Delete expired email and mobile sign-in codes';

    public function handle(EmailOtpRepositoryContract $codes, PhoneOtpRepositoryContract $phoneCodes): int
    {
        // Mobile (WhatsApp) codes too: same ten-minute life, same reasoning.
        $deleted = $codes->pruneExpired() + $phoneCodes->pruneExpired();

        $this->info("Pruned {$deleted} expired sign-in ".($deleted === 1 ? 'code.' : 'codes.'));

        return self::SUCCESS;
    }
}
