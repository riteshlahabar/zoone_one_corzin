<?php

declare(strict_types=1);

namespace App\Payment\Razorpay;

use App\Payment\Exceptions\GatewayRefusedException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Razorpay's REST API over Laravel's own HTTP client — no SDK package. It
 * talks to Razorpay and checks its signatures; it never writes a row.
 *
 * Amounts are integer paise, which is what Razorpay itself expects.
 */
final class RazorpayClient
{
    /** @param  array{key_id: ?string, key_secret: ?string, webhook_secret: ?string, base_url: string, timeout: int}  $config */
    public function __construct(private readonly array $config) {}

    public function isConfigured(): bool
    {
        return $this->keyId() !== '' && $this->secret() !== '';
    }

    /** Public key, safe to hand to Razorpay Checkout in the browser. */
    public function keyId(): string
    {
        return (string) ($this->config['key_id'] ?? '');
    }

    /**
     * Open a Razorpay order for an amount the server decided.
     *
     * @param  array<string, string>  $notes  Echoed back on every webhook.
     * @return array{id: string, amount: int}
     *
     * @throws GatewayRefusedException
     */
    public function createOrder(int $amountPaise, string $receipt, array $notes = []): array
    {
        $response = $this->send('creatingOrder', fn (PendingRequest $http) => $http->post('/orders', [
            'amount' => $amountPaise,
            'currency' => 'INR',
            'receipt' => substr($receipt, 0, 40),
            'notes' => $notes,
        ]));

        return ['id' => (string) $response->json('id'), 'amount' => (int) $response->json('amount')];
    }

    /**
     * Answer 7: before an unpaid order is cancelled, ask Razorpay whether a
     * payment was captured against it, so a lost callback never cancels a
     * successful payment.
     *
     * @return array{id: string, amount: int, started_at: ?int}|null the captured payment, if any
     */
    public function capturedPaymentFor(string $orderId): ?array
    {
        $response = $this->send('creatingOrder', fn (PendingRequest $http) => $http->get('/orders/'.$orderId.'/payments'));

        foreach ((array) $response->json('items', []) as $payment) {
            if (($payment['status'] ?? '') === 'captured') {
                return ['id' => (string) $payment['id'], 'amount' => (int) $payment['amount'], 'started_at' => (int) ($payment['created_at'] ?? 0) ?: null];
            }
        }

        return null;
    }

    /** Answer 9: a Razorpay plan for a subscription plan (monthly period). */
    public function createPlan(string $name, int $amountPaise, int $months): array
    {
        $response = $this->send('creatingOrder', fn (PendingRequest $http) => $http->post('/plans', [
            'period' => 'monthly',
            'interval' => max(1, $months),
            'item' => ['name' => substr($name, 0, 100), 'amount' => $amountPaise, 'currency' => 'INR'],
        ]));

        return ['id' => (string) $response->json('id')];
    }

    /** Requirement 6.11: an authorised recurring arrangement; the seller approves it at short_url. */
    public function createSubscription(string $planId, int $totalCount, array $notes = [], ?int $startAt = null): array
    {
        $response = $this->send('creatingOrder', fn (PendingRequest $http) => $http->post('/subscriptions', array_filter([
            'plan_id' => $planId,
            'total_count' => $totalCount,
            'customer_notify' => 1,
            'notes' => $notes,
            // First charge when the current paid period ends.
            'start_at' => $startAt,
        ], fn ($v) => $v !== null)));

        return ['id' => (string) $response->json('id'), 'short_url' => (string) $response->json('short_url')];
    }

    public function cancelSubscription(string $subscriptionId): void
    {
        $this->send('creatingOrder', fn (PendingRequest $http) => $http->post('/subscriptions/'.$subscriptionId.'/cancel', ['cancel_at_cycle_end' => 1]));
    }

    /**
     * Refund a captured payment, in part or in full. The same idempotency key
     * (at least 10 characters) always answers with the same refund.
     *
     * @return array{id: string, amount: int}
     *
     * @throws GatewayRefusedException
     */
    public function refund(string $paymentId, int $amountPaise, string $idempotencyKey): array
    {
        if (preg_match('/^pay_[A-Za-z0-9]+$/', $paymentId) !== 1) {
            throw GatewayRefusedException::refunding('razorpay', 'that is not a Razorpay payment id');
        }

        $response = $this->send('refunding', fn (PendingRequest $http) => $http->withHeaders(['X-Refund-Idempotency' => $idempotencyKey])->post(
            '/payments/'.$paymentId.'/refund',
            ['amount' => $amountPaise],
        ));

        return ['id' => (string) $response->json('id'), 'amount' => (int) $response->json('amount')];
    }

    /** Checkout's handler signature: HMAC-SHA256 of "order_id|payment_id" with the key secret. */
    public function paymentSignatureIsValid(string $orderId, string $paymentId, string $signature): bool
    {
        if ($this->secret() === '' || $orderId === '' || $paymentId === '' || $signature === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $orderId.'|'.$paymentId, $this->secret()), $signature);
    }

    /** Webhook signature: HMAC-SHA256 of the raw body with the webhook secret. */
    public function webhookSignatureIsValid(string $rawBody, string $signature): bool
    {
        $secret = (string) ($this->config['webhook_secret'] ?? '');

        if ($secret === '' || $rawBody === '' || $signature === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $rawBody, $secret), $signature);
    }

    /**
     * @param  'creatingOrder'|'refunding'  $failure
     * @param  callable(PendingRequest): Response  $call
     *
     * @throws GatewayRefusedException
     */
    private function send(string $failure, callable $call): Response
    {
        if (! $this->isConfigured()) {
            throw $this->refused($failure, 'the Razorpay keys are not set');
        }

        $http = Http::baseUrl(rtrim((string) $this->config['base_url'], '/'))
            ->withBasicAuth($this->keyId(), $this->secret())
            ->acceptJson()
            ->asJson()
            ->timeout((int) ($this->config['timeout'] ?? 15));

        try {
            $response = $call($http);
        } catch (ConnectionException) {
            throw $this->refused($failure, 'Razorpay could not be reached');
        }

        if ($response->failed()) {
            throw $this->refused(
                $failure,
                (string) ($response->json('error.description') ?? 'HTTP '.$response->status()),
            );
        }

        return $response;
    }

    private function refused(string $failure, string $reason): GatewayRefusedException
    {
        return $failure === 'refunding'
            ? GatewayRefusedException::refunding('razorpay', $reason)
            : GatewayRefusedException::creatingOrder('razorpay', $reason);
    }

    private function secret(): string
    {
        return (string) ($this->config['key_secret'] ?? '');
    }
}
