<?php

declare(strict_types=1);

namespace App\Actions\Payout;

use App\Actions\Payout\Data\SettlementDraft;
use App\Actions\Payout\Data\SettlementPeriod;
use App\Exceptions\PayoutBlockedException;
use App\Models\Payout;
use App\Models\Seller;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Turn one store's unsettled online sales into one settlement.
 *
 * Every line is the snapshot the order or booking already carries, less any
 * refunded product. net_paise is what the store is paid: the lines' total, or
 * less when its wallet no longer has it all (withdrawn, or used for commission
 * it owes). Payout::reduction() is the difference.
 *
 * An order reaches a settlement once: payout_lines.order_id is unique, and the
 * query excludes anything already lined. Both, deliberately — the query keeps
 * the run correct and the constraint keeps a concurrent run from paying twice.
 *
 * The store row is locked first, as RequestWithdrawalAction does, so a
 * settlement and a withdrawal cannot both spend the same balance.
 */
final class BuildSettlementAction
{
    public function __construct(private readonly UnsettledSales $sales) {}

    /** @throws PayoutBlockedException */
    public function handle(Seller $seller, SettlementPeriod $period): Payout
    {
        return DB::transaction(function () use ($seller, $period): Payout {
            Seller::query()->whereKey($seller->id)->lockForUpdate()->first();

            $draft = $this->sales->draft((int) $seller->id, $period);

            if ($draft->isEmpty()) {
                throw PayoutBlockedException::nothingToSettle((string) $seller->store_name);
            }

            if ($draft->payable()->isZero()) {
                throw PayoutBlockedException::nothingAvailable((string) $seller->store_name);
            }

            try {
                return $this->write($seller, $period, $draft);
            } catch (QueryException) {
                // The unique keys are the real guard against a double run; this
                // turns either of them into the message an admin can act on.
                throw PayoutBlockedException::alreadyBuilt((string) $seller->store_name);
            }
        });
    }

    private function write(Seller $seller, SettlementPeriod $period, SettlementDraft $draft): Payout
    {
        $payout = Payout::query()->create([
            'seller_id' => $seller->id,
            ...$period->toAttributes(),
            'orders_count' => count($draft->lines),
            'gross_paise' => $draft->total('gross_paise'),
            'commission_paise' => $draft->total('commission_paise'),
            'net_paise' => $draft->payable()->toPaise(),
        ]);

        foreach ($draft->lines as $line) {
            $payout->lines()->create($line);
        }

        return $payout->refresh()->load('lines');
    }
}
