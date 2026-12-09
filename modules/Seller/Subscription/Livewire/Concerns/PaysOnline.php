<?php

declare(strict_types=1);

namespace Modules\Seller\Subscription\Livewire\Concerns;

use App\Actions\Subscription\CancelSubscriptionRequestAction;
use App\Actions\Subscription\ConfirmSubscriptionPaymentAction;
use App\Actions\Subscription\StartSubscriptionCheckoutAction;
use App\Exceptions\SubscriptionBlockedException;
use App\Models\SellerSubscription;
use App\Payment\Razorpay\RazorpayClient;
use App\Repositories\Contracts\SubscriptionRepositoryContract;

/**
 * Razorpay Checkout for a plan request.
 *
 * The browser is told only the Razorpay order id and the public key; the
 * amount was fixed on the server when the order was opened. Every method
 * re-reads the request as *this store's* pending one, so an order id posted
 * from the browser can never settle another store's plan. The signed webhook
 * confirms the same payment independently if the browser closes too early.
 *
 * Expects the host to provide store().
 */
trait PaysOnline
{
    public function onlinePayments(): bool
    {
        return app(StartSubscriptionCheckoutAction::class)->available();
    }

    /** Re-open Checkout for this store's unpaid online request. */
    public function resumePayment(): void
    {
        $pending = $this->ownPending();

        if ($pending === null || ! $this->onlinePayments()) {
            return;
        }

        $this->openCheckout($pending);
    }

    /** Checkout's success handler posts here. Believed only if the signature verifies. */
    public function confirmRazorpay(string $orderId, string $paymentId, string $signature): void
    {
        $pending = $this->ownPending();

        if ($pending === null || strlen($orderId) > 64 || strlen($paymentId) > 64 || strlen($signature) > 128) {
            session()->flash('error', 'That payment does not belong to a request of yours.');
            $this->redirectRoute('seller.subscription.index', navigate: true);

            return;
        }

        try {
            $active = app(ConfirmSubscriptionPaymentAction::class)->fromCheckout($pending, $orderId, $paymentId, $signature);
            session()->flash('success', "Payment received — you are on the {$active->plan_name} plan. Your store is live.");
        } catch (SubscriptionBlockedException $e) {
            session()->flash('error', $e->getMessage());
        }

        $this->redirectRoute('seller.subscription.index', navigate: true);
    }

    /** Withdraw an unpaid request so a different plan can be chosen. */
    public function cancelRequest(): void
    {
        $pending = $this->ownPending();

        if ($pending !== null) {
            try {
                app(CancelSubscriptionRequestAction::class)->handle($pending);
                session()->flash('success', 'Your plan request was cancelled. You can choose another plan.');
            } catch (SubscriptionBlockedException $e) {
                session()->flash('error', $e->getMessage());
            }
        }

        $this->redirectRoute('seller.subscription.index', navigate: true);
    }

    /** @throws SubscriptionBlockedException */
    private function openCheckout(SellerSubscription $subscription): void
    {
        $subscription = app(StartSubscriptionCheckoutAction::class)->handle($subscription);
        $owner = auth()->user();

        $this->dispatch('zo-razorpay-open', options: [
            'key' => app(RazorpayClient::class)->keyId(),
            'order_id' => $subscription->gateway_order_id,
            'amount' => (int) $subscription->price_paise,
            'currency' => 'INR',
            'name' => 'ZOONE ONE',
            'description' => $subscription->plan_name.' plan',
            'prefill' => ['name' => $owner?->name, 'email' => $owner?->email, 'contact' => $this->store()->phone],
            'notes' => ['subscription_id' => (string) $subscription->id],
            'theme' => ['color' => '#7366ff'],
        ]);
    }

    private function ownPending(): ?SellerSubscription
    {
        return app(SubscriptionRepositoryContract::class)->pendingFor((int) $this->store()->id);
    }
}
