<?php

declare(strict_types=1);

namespace App\Actions\Payment\Concerns;

use App\Enums\PaymentStatus;
use App\Exceptions\PaymentFailedException;
use App\Models\Payment;

/**
 * The only writer of payments.status in the application.
 *
 * There is no PaymentStateMachine: the legal moves are four and they are on
 * the enum, so a second class would only forward to it. The discipline that
 * matters is the same one orders have — one writer, asked before it writes.
 */
trait ChangesPaymentStatus
{
    /**
     * @param  array<string, mixed>  $stamps  the gateway ids and times this move earns
     *
     * @throws PaymentFailedException
     */
    private function applyPaymentStatus(
        Payment $payment,
        PaymentStatus $target,
        array $stamps = [],
    ): Payment {
        if (! in_array($target, $payment->status->allowedTransitions(), true)) {
            throw PaymentFailedException::transitionDenied($payment->status, $target);
        }

        $payment->forceFill([
            'status' => $target->value,
            ...$stamps,
        ])->save();

        return $payment->refresh();
    }
}
