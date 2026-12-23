<?php

declare(strict_types=1);

namespace Modules\Customer\Payment\Livewire\Concerns;

use App\Actions\Payment\ConfirmCheckoutPaymentAction;
use App\Actions\Payment\StartCheckoutPaymentAction;
use App\Exceptions\PaymentFailedException;
use App\Payment\CustomerPayable;
use App\Payment\Data\GatewayCallback;
use App\Payment\OnlinePayments;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Modules\Customer\Payment\Support\PaymentOutcome;
use Throwable;

/**
 * Requirements 7.1 and 7.3: opens Razorpay over the page the customer is on,
 * for a checkout's store orders, one booking or one table booking, and takes
 * its answer. The view includes `customer::payment.script`.
 *
 * The browser is given the gateway order id and the amount this server
 * decided. What it sends back is believed only when the gateway order is the
 * signed-in customer's own and the signature verifies; the webhook and the
 * unpaid sweep confirm the same payment on their own.
 */
trait TakesPayment
{
    /** The checkout, booking or table booking being paid. Set by the server; the browser cannot change it. */
    #[Locked]
    public ?string $payReference = null;

    /**
     * While a payment is open the page behind it is not drawn again: what it
     * showed (the basket, the booking draft) has already become the order.
     */
    public function hydrateTakesPayment(): void
    {
        if ($this->payReference !== null) {
            $this->skipRender();
        }
    }

    /** Razorpay's success handler. */
    public function confirmPayment(string $orderId, string $paymentId, string $signature): void
    {
        $payable = $this->payable();

        if (strlen($orderId) > 64 || strlen($paymentId) > 64 || strlen($signature) > 128 || ! $payable->hasGatewayOrder($orderId)) {
            $this->leaveFor(PaymentOutcome::refused($payable, 'That payment does not belong to this checkout.'));

            return;
        }

        try {
            app(ConfirmCheckoutPaymentAction::class)->fromCheckout(new GatewayCallback($orderId, $paymentId, $signature));
        } catch (PaymentFailedException $e) {
            $this->leaveFor(PaymentOutcome::refused($payable, $e->getMessage()));

            return;
        }

        $this->leaveFor(PaymentOutcome::paid($this->payable()));
    }

    /** Razorpay was closed, or could not be opened in the browser. */
    public function paymentNotCompleted(): void
    {
        $this->leaveFor(PaymentOutcome::closed($this->payable()));
    }

    /** Called once the order or booking is saved, so a gateway that is down never loses it: it can be paid from its own page. */
    private function openPayment(string $reference): void
    {
        $this->payReference = $reference;
        $this->skipRender();
        $payable = $this->payable();

        if (! $payable->isPending()) {
            $this->leaveFor(PaymentOutcome::closed($payable));

            return;
        }

        try {
            $payments = app(StartCheckoutPaymentAction::class)->forPayable($payable);
        } catch (PaymentFailedException $e) {
            $this->leaveFor(PaymentOutcome::refused($payable, $e->getMessage()));

            return;
        } catch (Throwable $e) {
            report($e);
            $this->leaveFor(PaymentOutcome::refused($payable, 'The payment could not be opened. Tap Pay now to try again.'));

            return;
        }

        $this->dispatch(
            'zo-pay-open',
            options: app(OnlinePayments::class)->checkoutOptions(
                (string) $payments->first()->gateway_order_id,
                (int) $payments->sum('amount_paise'),
                $payable->orders->isEmpty() ? 'Booking '.$payable->reference : $payments->count().' store order(s)',
                Auth::user(),
            ),
            back: PaymentOutcome::detailsUrl($payable),
        )->self();
    }

    private function leaveFor(PaymentOutcome $outcome): void
    {
        session()->flash($outcome->flashKey, $outcome->message);
        $this->redirectRoute($outcome->route, $outcome->parameters, navigate: false);
    }

    /** The signed-in customer's own, looked up again on every call; anybody else's is a 404. */
    private function payable(): CustomerPayable
    {
        return CustomerPayable::find((string) $this->payReference, (int) Auth::id()) ?? abort(404);
    }
}
