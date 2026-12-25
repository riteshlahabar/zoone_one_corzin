<?php

declare(strict_types=1);

namespace Modules\Seller\Http\Controllers;

use App\Actions\Payment\ConfirmCheckoutPaymentAction;
use App\Actions\Subscription\ConfirmSubscriptionPaymentAction;
use App\Actions\Subscription\RenewSubscriptionAction;
use App\Exceptions\SubscriptionBlockedException;
use App\Payment\Razorpay\RazorpayClient;
use App\Repositories\Contracts\PaymentRepositoryContract;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Razorpay's server-to-server notice that a payment went through.
 *
 * Public by necessity, so nothing in the body is believed until the
 * X-Razorpay-Signature header — an HMAC of the raw body with the webhook
 * secret — verifies. With no secret configured every call is refused.
 * Subscriptions, checkouts, bookings, table bookings and lodging bookings are
 * acted on; the rest is acknowledged and ignored so Razorpay stops retrying it.
 */
final class RazorpayWebhookController
{
    private const EVENTS = ['payment.captured', 'order.paid'];

    public function __invoke(Request $request, RazorpayClient $razorpay, ConfirmSubscriptionPaymentAction $confirm): Response
    {
        if (! $razorpay->webhookSignatureIsValid($request->getContent(), (string) $request->header('X-Razorpay-Signature', ''))) {
            return response('Invalid signature.', 400);
        }

        $event = json_decode($request->getContent(), true);
        $name = is_array($event) ? (string) data_get($event, 'event') : '';

        // Requirements 6.9–6.11: a recurring charge renewed a store's plan.
        if ($name === 'subscription.charged') {
            app(RenewSubscriptionAction::class)->fromGateway(
                (string) data_get($event, 'payload.subscription.entity.id', ''),
                (string) data_get($event, 'payload.payment.entity.id', ''),
            );

            return response('OK', 200);
        }

        $payment = is_array($event) ? data_get($event, 'payload.payment.entity') : null;

        if (! is_array($payment) || ! in_array($name, self::EVENTS, true)) {
            return response('Ignored.', 200);
        }

        $kind = $this->kindOf($payment);

        // Requirement 7.3: a customer checkout, a booking, a table booking or a lodging booking paid online.
        if (in_array($kind, ['checkout', 'booking', 'table_booking', 'lodging_booking'], true)) {
            app(ConfirmCheckoutPaymentAction::class)->fromGateway(
                (string) data_get($payment, 'order_id', ''),
                (string) data_get($payment, 'id', ''),
                (int) data_get($payment, 'amount', 0),
                // When the event happened, however late it is delivered.
                (int) data_get($event, 'created_at', 0) ?: null,
            );

            return response('OK', 200);
        }

        if ($kind !== 'subscription') {
            return response('Ignored.', 200);
        }

        try {
            $confirm->fromWebhook(
                (string) data_get($payment, 'order_id', ''),
                (string) data_get($payment, 'id', ''),
                (int) data_get($payment, 'amount', 0),
            );
        } catch (SubscriptionBlockedException) {
            return response('Ignored.', 200);
        }

        return response('OK', 200);
    }

    /**
     * What was paid for. The app writes the kind on the Razorpay order, and
     * Razorpay does not promise to repeat an order's notes on its payment.
     * Without one, the gateway order id says: a row of ours in payments is a
     * customer's; anything else is matched against subscriptions, or nothing.
     *
     * @param  array<string, mixed>  $payment
     */
    private function kindOf(array $payment): string
    {
        $kind = data_get($payment, 'notes.kind');

        if (is_string($kind) && $kind !== '') {
            return $kind;
        }

        return app(PaymentRepositoryContract::class)->findByGatewayOrderId((string) data_get($payment, 'order_id', '')) !== null
            ? 'checkout'
            : 'subscription';
    }
}
