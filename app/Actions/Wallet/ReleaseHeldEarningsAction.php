<?php

declare(strict_types=1);

namespace App\Actions\Wallet;

use App\Enums\LedgerHoldStatus;
use App\Models\SellerLedgerEntry;
use App\Repositories\Contracts\SellerLedgerRepositoryContract;
use App\Support\IstDate;
use Illuminate\Support\Collection;

/**
 * Frees held earnings whose return window has closed, so they count towards
 * Available and the settlement run. An order with a refund request awaiting
 * a decision stays held until the request is decided.
 *
 * Idempotent and safe to overlap: rows are read in id chunks and each update
 * is guarded on hold_status = on_hold, so a row already released (or reversed
 * by a refund in between) is never touched twice.
 */
final class ReleaseHeldEarningsAction
{
    private const CHUNK = 500;

    public function __construct(private readonly SellerLedgerRepositoryContract $ledger) {}

    /** @return int How many entries were released. */
    public function handle(): int
    {
        $released = 0;

        $this->ledger->releasableQuery(IstDate::now())
            ->select('id')
            ->chunkById(self::CHUNK, function (Collection $rows) use (&$released): void {
                $released += SellerLedgerEntry::query()
                    ->whereKey($rows->pluck('id')->all())
                    ->where('hold_status', LedgerHoldStatus::OnHold->value)
                    ->update(['hold_status' => LedgerHoldStatus::Released->value]);
            });

        return $released;
    }
}
