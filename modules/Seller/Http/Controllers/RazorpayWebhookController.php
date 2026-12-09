<?php

declare(strict_types=1);

namespace Modules\Seller\Http\Controllers;

use App\Actions\Subscription\ConfirmSubscriptionPaymentAction;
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
 * Only subscription payments are acted on today; anything else is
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
        $payment = is_array($event) ? data_get($event, 'payload.payment.entity') : null;

        if (! is_array($payment)
            || ! in_array(data_get($event, 'event'), self::EVENTS, true)
            || data_get($payment, 'notes.kind') !== 'subscription') {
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
