<?php

declare(strict_types=1);

namespace Modules\Seller\Http\Controllers;

use App\Actions\Payment\ConfirmCheckoutPaymentAction;
use App\Actions\Subscription\ConfirmSubscriptionPaymentAction;
use App\Actions\Subscription\RenewSubscriptionAction;
use App\Exceptions\SubscriptionBlockedException;
use App\Payment\Razorpay\RazorpayClient;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Razorpay's server-to-server notice that a payment went through.
 *
 * Public by necessity, so nothing in the body is believed until the
 * X-Razorpay-Signature header — an HMAC of the raw body with the webhook
 * secret — verifies. With no secret configured every call is refused.
 * Subscriptions, checkouts, bookings and table bookings are acted on; the rest is
 * acknowledged and ignored so Razorpay stops retrying it.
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

        // Requirement 7.3: a customer checkout, a booking or a table booking paid online.
        if (in_array(data_get($payment, 'notes.kind'), ['checkout', 'booking', 'table_booking'], true)) {
            app(ConfirmCheckoutPaymentAction::class)->fromGateway(
                (string) data_get($payment, 'order_id', ''),
                (string) data_get($payment, 'id', ''),
                (int) data_get($payment, 'amount', 0),
            );

            return response('OK', 200);
        }

        if (data_get($payment, 'notes.kind') !== 'subscription') {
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
}
