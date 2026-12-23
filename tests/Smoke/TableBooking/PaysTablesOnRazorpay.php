<?php

declare(strict_types=1);

namespace Tests\Smoke\TableBooking;

use App\Models\TableBooking;
use App\Payment\Contracts\PaymentGateway;
use App\Payment\Razorpay\RazorpayClient;
use Closure;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Payment\Livewire\PayNow;

/**
 * Razorpay with made-up keys and a faked API: no call leaves the machine.
 * A webhook carries the notes the app itself gave the Razorpay order, so a
 * kind the app opens and the webhook does not know is noticed.
 */
trait PaysTablesOnRazorpay
{
    private const KEY_SECRET = 'test_key_secret';

    private const HOOK_SECRET = 'test_webhook_secret';

    /** @var array<string, array<string, string>> Razorpay order id => the notes it was opened with */
    private array $notes = [];

    /** @var array<string, array{id: string, amount: int, status: string}> Razorpay order id => the payment it took, for the unpaid check */
    private array $captured = [];

    private function useFakeRazorpay(): void
    {
        config([
            'payment.driver' => 'razorpay', 'payment.razorpay.key_id' => 'rzp_test_table',
            'payment.razorpay.key_secret' => self::KEY_SECRET, 'payment.razorpay.webhook_secret' => self::HOOK_SECRET,
            'services.whatsapp.base_url' => 'http://127.0.0.1:8047', 'services.whatsapp.api_key' => 'smoke-test-key',
        ]);
        $this->app->forgetInstance(RazorpayClient::class);
        $this->app->forgetInstance(PaymentGateway::class);
        Http::preventStrayRequests();
        Http::fake(fn (Request $request) => match (true) {
            str_ends_with($request->url(), '/v1/orders') => $this->openedOrder($request),
            str_ends_with($request->url(), '/refund') => Http::response(['id' => 'rfnd_1', 'amount' => $request['amount']]),
            str_ends_with($request->url(), '/payments') => Http::response(['items' => array_filter([$this->captured[basename(dirname($request->url()))] ?? null])]),
            default => Http::response(['success' => true, 'connected' => true, 'state' => 'ready']),
        });
    }

    private function openedOrder(Request $request)
    {
        $id = 'order_T'.(count($this->notes) + 1);
        $this->notes[$id] = $request['notes'];

        return Http::response(['id' => $id, 'amount' => $request['amount']]);
    }

    /** Razorpay's own delivery: the raw body signed with the webhook secret. */
    private function webhook(string $gatewayOrderId, string $paymentId, int $amount = 10000, string $event = 'payment.captured', string $secret = self::HOOK_SECRET, ?array $notes = null): TestResponse
    {
        $body = (string) json_encode(['event' => $event, 'payload' => ['payment' => ['entity' => [
            'id' => $paymentId, 'order_id' => $gatewayOrderId, 'amount' => $amount, 'status' => 'captured',
            'notes' => $notes ?? $this->notes[$gatewayOrderId] ?? ['kind' => 'table_booking'],
        ]]]]);

        return $this->call('POST', '/seller/razorpay/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, $secret),
        ], $body);
    }

    /** The booking's Pay now button with Razorpay open over it. */
    private function payPage(TableBooking $booking): Testable
    {
        return Livewire::actingAs($this->diner)->test(PayNow::class, ['reference' => $booking->reference])->call('pay')->assertDispatched('zo-pay-open');
    }

    private function confirmInBrowser(Testable $page, string $gatewayOrderId, string $paymentId): void
    {
        $page->call('confirmPayment', $gatewayOrderId, $paymentId, hash_hmac('sha256', $gatewayOrderId.'|'.$paymentId, self::KEY_SECRET))
            ->assertRedirect();
    }

    /** Runs once, while Razorpay is still answering a call to this address: something else happens at that very moment. */
    private function duringTheCallTo(string $urlEnd, Closure $meanwhile): void
    {
        Http::fake(function (Request $request) use ($urlEnd, &$meanwhile): null {
            if ($meanwhile !== null && str_ends_with($request->url(), $urlEnd)) {
                [$run, $meanwhile] = [$meanwhile, null];
                $run();
            }

            return null;
        });
    }

    private function refundsSent(): int
    {
        return Http::recorded(fn (Request $request): bool => str_ends_with($request->url(), '/refund'))->count();
    }
}
