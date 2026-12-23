<?php

declare(strict_types=1);

namespace Modules\Admin\Payout\Livewire\Concerns;

use App\Actions\Payout\MarkPayoutPaidAction;
use App\Exceptions\PayoutBlockedException;
use App\Models\Payout;
use App\Support\Wallet\SellerWallet;
use Illuminate\Validation\ValidationException;

/**
 * An operator claiming the bank transfer has left — the only decision on a
 * settlement, and the only writer of payouts.status in the application.
 *
 * It insists on a reference, and so does MarkPayoutPaidAction. Both, because
 * this is the row a store quotes when it says it was never paid: a settlement
 * marked paid with nothing to trace is worse than one still pending. The
 * action's check is the floor; this one is what puts the message on the field.
 *
 * Expects the host component to provide payoutOrFail().
 */
trait ConfirmsTheTransfer
{
    public bool $confirming = false;

    public string $reference = '';

    public function openTransfer(): void
    {
        $this->confirming = true;
        $this->resetValidation();
    }

    public function closeTransfer(): void
    {
        $this->confirming = false;
        $this->reference = '';
        $this->resetValidation();
    }

    public function markPaid(): void
    {
        $payout = $this->payoutOrFail();

        // Re-asked after the screen was drawn: another operator may have
        // marked this one paid in the meantime, and a stale button must not
        // overwrite their reference with a second one.
        if ($payout->isPaid()) {
            session()->flash('error', "Settlement #{$payout->id} was already marked paid.");
            $this->closeTransfer();

            return;
        }

        $this->validateReference();

        try {
            $paid = app(MarkPayoutPaidAction::class)->handle(
                payout: $payout,
                by: auth()->user(),
                reference: $this->reference,
            );

            session()->flash(
                'success',
                "{$paid->net()->format()} to {$paid->seller->store_name} is marked paid against {$paid->reference}.",
            );
        } catch (PayoutBlockedException $e) {
            session()->flash('error', $e->getMessage());
        }

        $this->closeTransfer();
    }

    /** @throws ValidationException */
    private function validateReference(): void
    {
        try {
            $this->validate(
                ['reference' => ['required', 'string', 'min:4', 'max:120']],
                [
                    'reference.required' => 'Enter the bank reference for this transfer. It is what the store will quote back.',
                    'reference.min' => 'A reference of fewer than four characters will not identify the transfer later.',
                    'reference.max' => 'Keep the reference under 120 characters.',
                ],
            );
        } catch (ValidationException $e) {
            // Livewire fills the error bag from its own exception() hook, which
            // runs after this method unwinds — so fill it here or the focus
            // dispatch below points the browser at a field with no message.
            $this->setErrorBag($e->validator->errors());
            $this->dispatch('crud-focus-invalid', field: 'reference');

            throw $e;
        }
    }

    /**
     * Said before the money is sent, not after: why the store's wallet does
     * not cover this settlement. Null when it does. MarkPayoutPaidAction
     * refuses on the same figure.
     */
    private function transferBlocked(Payout $payout): ?string
    {
        $cover = app(SellerWallet::class)->summary((int) $payout->seller_id)->settlementCover();

        return $payout->net()->greaterThan($cover)
            ? PayoutBlockedException::walletDoesNotCover($payout->net(), $cover)->getMessage()
            : null;
    }

    /**
     * Whether to draw the button at all. PayoutStatus decides, not the screen,
     * so the day a MarkPayoutFailedAction exists this needs no change.
     *
     * Public because the view asks it — a Blade template rendered by a Livewire
     * component cannot reach a private method on it.
     */
    public function mayMarkPaid(Payout $payout): bool
    {
        return $payout->status->allowedTransitions() !== [];
    }
}
