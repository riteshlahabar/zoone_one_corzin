<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Exceptions\PaymentFailedException;
use App\Exceptions\RefundBlockedException;
use App\Models\Order;
use App\Models\SellerLedgerEntry;
use Illuminate\Support\Facades\Http;

/** What the refund tests read back: the calls to Razorpay, the wallet's refund entries, a refusal's message. */
trait ReadsSentRefunds
{
    private function refundEntries(Order $order): int
    {
        return SellerLedgerEntry::query()->ofOrders((int) $order->id)->where('type', 'refund')->count();
    }

    /** @return list<int> */
    private function sentAmounts(): array
    {
        return Http::recorded()->map(fn (array $pair): int => $pair[0]['amount'])->values()->all();
    }

    /** @return list<string> */
    private function sentKeys(): array
    {
        return Http::recorded()->map(fn (array $pair): string => $pair[0]->header('X-Refund-Idempotency')[0])->values()->all();
    }

    private function assertRefused(callable $attempt, string $message): void
    {
        try {
            $attempt();
        } catch (RefundBlockedException|PaymentFailedException $e) {
            $this->assertStringContainsString($message, $e->getMessage());

            return;
        }

        $this->fail('Expected a refusal: '.$message);
    }
}
