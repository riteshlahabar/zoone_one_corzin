<?php

declare(strict_types=1);

namespace App\Actions\Payout;

use App\Actions\Wallet\RecordPayoutPaidAction;
use App\Enums\PayoutStatus;
use App\Enums\UserRole;
use App\Exceptions\PayoutBlockedException;
use App\Models\Payout;
use App\Models\User;
use App\Support\IstDate;
use Illuminate\Support\Facades\DB;

/**
 * An admin confirming the transfer left the bank.
 *
 * The only writer of payouts.status. It insists on a reference because this is
 * the row a store will quote when it says it was not paid, and a settlement
 * marked paid with nothing to trace is worse than one still pending.
 *
 * Money leaving the business is an admin act, so the role is checked here as
 * well as on the screen — the floor, not the gate, exactly as
 * ForceOrderStatusAction carries it. `EnsureAdmin` on menu 8 is still what
 * stops a stranger reaching the screen; this is what stops a second caller
 * added later from skipping that check by accident.
 */
final class MarkPayoutPaidAction
{
    public function __construct(private readonly RecordPayoutPaidAction $ledger) {}

    /** @throws PayoutBlockedException */
    public function handle(Payout $payout, User $by, string $reference): Payout
    {
        if ($by->role !== UserRole::Admin) {
            throw PayoutBlockedException::notAnAdministrator();
        }

        if (! in_array(PayoutStatus::Paid, $payout->status->allowedTransitions(), true)) {
            throw PayoutBlockedException::transitionDenied($payout->status, PayoutStatus::Paid);
        }

        $reference = trim($reference);

        if ($reference === '') {
            throw PayoutBlockedException::referenceRequired();
        }

        // The status and the wallet debit land together or not at all.
        return DB::transaction(function () use ($payout, $by, $reference): Payout {
            $payout->forceFill([
                'status' => PayoutStatus::Paid->value,
                'reference' => $reference,
                'paid_at' => IstDate::now(),
                'paid_by' => $by->id,
            ])->save();

            $this->ledger->handle($payout);

            return $payout->refresh();
        });
    }
}
