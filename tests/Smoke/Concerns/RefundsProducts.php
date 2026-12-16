<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Actions\Order\Data\OrderLineData;
use App\Actions\Order\Data\OrderTotals;
use App\Actions\Order\MarkOrderPlacedAction;
use App\Actions\Refund\ApproveRefundRequestAction;
use App\Actions\Refund\RequestRefundAction;
use App\Enums\RefundReason;
use App\Enums\RefundRequestType;
use App\Models\Item;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RefundRequest;
use App\Models\Seller;
use App\Payment\Contracts\PaymentGateway;
use App\Payment\Razorpay\RazorpayClient;
use App\Support\Money;
use App\Support\Wallet\SellerWallet;
use App\Support\Wallet\WalletSummary;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;

/** Delivered orders, one online payment over several stores, and product refunds on them. */
trait RefundsProducts
{
    use BuildsAWallet;

    /** A second or third store of the same city, trading like the first. */
    private function anotherStore(string $name): Seller
    {
        $store = $this->store->replicate();
        $store->forceFill(['store_name' => $name, 'slug' => str($name)->slug()->toString()])->save();

        return $store->refresh();
    }

    /**
     * A delivered order with a ₹30 delivery fee.
     *
     * @param  list<array{0: Item, 1: int, 2?: int}>  $lines  item, quantity, coupon share in paise
     */
    private function deliveredWith(array $lines, ?Seller $store = null, int $gstBps = 0, ?string $paidWith = null): Order
    {
        $snapshots = array_map(function (array $line) use ($gstBps): OrderLineData {
            $data = OrderLineData::fromItem($line[0], $line[1], $this->slab, $gstBps);

            return isset($line[2]) ? $data->withDiscount($line[2], $this->slab) : $data;
        }, $lines);

        $order = $this->makeOrder([[$lines[0][0], 1]]);
        $order->lines()->delete();
        $order->forceFill([
            'seller_id' => ($store ?? $this->store)->id,
            'seller_gstin' => $gstBps > 0 ? '27ABCDE1234F1Z5' : null,
        ]);
        $order->fill(OrderTotals::fromLines($snapshots, Money::fromRupees('30'), sellerKeepsFee: true)->toAttributes())->save();

        foreach ($snapshots as $snapshot) {
            $order->lines()->create($snapshot->toAttributes());
        }

        if ($paidWith !== null) {
            Payment::query()->create([
                'order_id' => $order->id, 'gateway' => 'razorpay', 'gateway_order_id' => 'order_'.$paidWith, 'amount_paise' => $order->grand_total_paise,
            ])->forceFill(['status' => 'paid', 'paid_at' => now(), 'gateway_payment_id' => 'pay_'.$paidWith])->save();
        }

        $order = app(MarkOrderPlacedAction::class)->handle($order->refresh());
        $this->walkToDelivered($order);

        return $order->refresh();
    }

    /** @param  array<int, int>  $quantities  order line id => quantity */
    private function askFor(Order $order, array $quantities): RefundRequest
    {
        return app(RequestRefundAction::class)->handle(
            $order, $this->customer, RefundRequestType::RefundOnly, RefundReason::Damaged, $quantities, 'It arrived broken.',
        );
    }

    private function approve(RefundRequest $request): RefundRequest
    {
        return app(ApproveRefundRequestAction::class)->handle($request, $this->marketplaceAdmin);
    }

    private function wallet(?Seller $store = null): WalletSummary
    {
        return app(SellerWallet::class)->summary((int) ($store ?? $this->store)->id);
    }

    /** Razorpay with made-up keys; no call ever leaves the machine. */
    private function fakeRazorpay(mixed $answer = null): void
    {
        config([
            'payment.driver' => 'razorpay', 'payment.razorpay.key_id' => 'rzp_test_refund',
            'payment.razorpay.key_secret' => 'refund-secret', 'payment.razorpay.webhook_secret' => 'refund-hook',
        ]);
        app()->forgetInstance(RazorpayClient::class);
        app()->forgetInstance(PaymentGateway::class);
        Http::swap(new Factory); // a later fake replaces the earlier one
        Http::preventStrayRequests();
        Http::fake(['api.razorpay.com/v1/payments/*/refund' => $answer ?? fn ($r) => Http::response(['id' => 'rfnd_'.substr(md5($r->url().$r->body()), 0, 8), 'amount' => $r['amount']])]);
    }
}
