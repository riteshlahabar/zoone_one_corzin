<?php

declare(strict_types=1);

namespace Tests\Smoke\Payment;

use App\Models\Order;
use App\Payment\Contracts\PaymentGateway;
use App\Payment\Razorpay\RazorpayClient;
use Illuminate\Http\Client\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;

/**
 * One customer payment on Razorpay with made-up keys and a faked API: no call
 * leaves the machine, and every refund asked for is recorded.
 */
trait PaysOrdersOnRazorpay
{
    private const KEY_SECRET = 'test_key_secret';

    private const HOOK_SECRET = 'test_webhook_secret';

    private const GATEWAY_ORDER = 'order_M1';

    private bool $refundsRefused = false;

    /** @var list<array<string, mixed>> what Razorpay says was paid on the order */
    private array $onRazorpay = [];

    /** @var list<array{string, array<string, mixed>}> message and context of every error logged */
    private array $errorsLogged = [];

    private function useFakeRazorpay(): void
    {
        config([
            'payment.driver' => 'razorpay', 'payment.razorpay.key_id' => 'rzp_test_marked',
            'payment.razorpay.key_secret' => self::KEY_SECRET, 'payment.razorpay.webhook_secret' => self::HOOK_SECRET,
        ]);
        $this->app->forgetInstance(RazorpayClient::class);
        $this->app->forgetInstance(PaymentGateway::class);
        Event::listen(function (MessageLogged $log): void {
            if ($log->level === 'error') {
                $this->errorsLogged[] = [$log->message, $log->context];
            }
        });
        Http::preventStrayRequests();
        Http::fake(fn (Request $request) => match (true) {
            str_ends_with($request->url(), '/v1/orders') => Http::response(['id' => self::GATEWAY_ORDER, 'amount' => $request['amount']]),
            str_ends_with($request->url(), '/orders/'.self::GATEWAY_ORDER.'/payments') => Http::response(['items' => $this->onRazorpay]),
            str_ends_with($request->url(), '/refund') && $this->refundsRefused => Http::response(['error' => ['description' => 'Not enough balance']], 400),
            str_ends_with($request->url(), '/refund') => Http::response(['id' => 'rfnd_M1', 'amount' => $request['amount']]),
            default => Http::response(['success' => true]),
        });
    }

    /** Razorpay's own delivery, signed with the webhook secret. */
    private function webhook(int $paise, ?int $capturedAt = null, string $event = 'payment.captured'): void
    {
        $body = (string) json_encode(['event' => $event, 'created_at' => $capturedAt ?? now()->getTimestamp(), 'payload' => ['payment' => ['entity' => [
            'id' => 'pay_M1', 'order_id' => self::GATEWAY_ORDER, 'amount' => $paise, 'status' => 'captured', 'notes' => ['kind' => 'checkout'],
        ]]]]);

        $this->call('POST', '/seller/razorpay/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, self::HOOK_SECRET),
        ], $body)->assertOk();
    }

    private function confirmInBrowser(Testable $page): Testable
    {
        $this->actingAs($this->customer);

        return $page->call('confirmPayment', self::GATEWAY_ORDER, 'pay_M1', hash_hmac('sha256', self::GATEWAY_ORDER.'|pay_M1', self::KEY_SECRET));
    }

    /** @return list<int> paise of every refund Razorpay was asked for */
    private function refundsSent(): array
    {
        return $this->refundCalls()->map(fn (array $pair): int => $pair[0]['amount'])->values()->all();
    }

    private function refundCalls(): Collection
    {
        return Http::recorded(fn (Request $request): bool => str_ends_with($request->url(), '/refund'));
    }

    /** One error line, and it names the order and the payment, ours and Razorpay's. */
    private function assertLogged(Order $order, string $message): void
    {
        $this->assertSame([$message], array_column($this->errorsLogged, 0));
        $this->assertSame(
            ['order' => $order->order_number, 'payment' => (int) $order->payments()->sole()->id, 'gateway_payment' => 'pay_M1'],
            array_diff_key($this->errorsLogged[0][1], ['error' => true]),
        );
    }
}
