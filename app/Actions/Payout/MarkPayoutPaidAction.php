<?php

declare(strict_types=1);

namespace App\Actions\Payout;

use App\Enums\PayoutStatus;
use App\Exceptions\PayoutBlockedException;
use App\Models\Payout;
use App\Models\User;
use App\Support\IstDate;

/**
 * An admin confirming the transfer left the bank.
 *
 * The only writer of payouts.status. It insists on a reference because this is
 * the row a store will quote when it says it was not paid, and a settlement
 * marked paid with nothing to trace is worse than one still pending.
 *
 * It does not authorize: whoever builds the admin payout screen must, the same
 * note OrderStateMachine::force() carries.
 */
final class MarkPayoutPaidAction
{
    /** @throws PayoutBlockedException */
    public function handle(Payout $payout, User $by, string $reference): Payout
    {
        if (! in_array(PayoutStatus::Paid, $payout->status->allowedTransitions(), true)) {
            throw PayoutBlockedException::transitionDenied($payout->status, PayoutStatus::Paid);
        }

        $reference = trim($reference);

        if ($reference === '') {
            throw PayoutBlockedException::referenceRequired();
        }

        $payout->forceFill([
            'status' => PayoutStatus::Paid->value,
            'reference' => $reference,
            'paid_at' => IstDate::now(),
            'paid_by' => $by->id,
        ])->save();

        return $payout->refresh();
    }
}
