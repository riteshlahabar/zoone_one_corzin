<?php

declare(strict_types=1);

namespace App\Payment;

use App\Models\User;
use App\Payment\Gateways\RazorpayGateway;
use App\Payment\Gateways\SimulatedGateway;
use App\Payment\Razorpay\RazorpayClient;
use App\Support\BusinessName;
use App\Support\Money;

/**
 * Is online payment switched on, and what does the browser need to open it?
 *
 * Razorpay when PAYMENT_DRIVER=razorpay and both keys are set; the simulated
 * gateway when PAYMENT_DRIVER=simulated (answer 10). Anything else means
 * online payment is off and only COD / manual payment is offered.
 */
final class OnlinePayments
{
    /** Razorpay refuses an order below ₹1. */
    private const MIN_PAISE = 100;

    public function __construct(private readonly RazorpayClient $razorpay) {}

    public function driver(): string
    {
        return (string) config('payment.driver');
    }

    public function available(): bool
    {
        return match ($this->driver()) {
            SimulatedGateway::KEY => true,
            RazorpayGateway::KEY => $this->razorpay->isConfigured(),
            default => false,
        };
    }

    /** Online payment is on and this total is large enough for the gateway to take. */
    public function canCollect(Money $total): bool
    {
        return $this->available() && $total->toPaise() >= self::MIN_PAISE;
    }

    public function isSimulated(): bool
    {
        return $this->driver() === SimulatedGateway::KEY;
    }

    /** What customers really get today, for the admin's settings screen. Reads the key's prefix, never returns a key. */
    public function mode(): PaymentMode
    {
        return match (true) {
            $this->isSimulated() => PaymentMode::Simulated,
            $this->driver() !== RazorpayGateway::KEY => PaymentMode::Off,
            ! $this->razorpay->isConfigured() => PaymentMode::KeysMissing,
            str_starts_with($this->razorpay->keyId(), 'rzp_live_') => PaymentMode::Live,
            default => PaymentMode::Test,
        };
    }

    /** @return array<string, mixed> options for window.zoPay() */
    public function checkoutOptions(string $gatewayOrderId, int $amountPaise, string $description, ?User $user = null): array
    {
        $options = [
            'key' => $this->isSimulated() ? 'simulated' : $this->razorpay->keyId(),
            'order_id' => $gatewayOrderId,
            'amount' => $amountPaise,
            'currency' => 'INR',
            'name' => BusinessName::current(),
            'description' => $description,
            'prefill' => array_filter(['name' => $user?->name, 'email' => $user?->email, 'contact' => $user?->phone ?? null]),
            'theme' => ['color' => '#7366ff'],
        ];

        if ($this->isSimulated()) {
            $options['simulated'] = SimulatedGateway::paymentFor($gatewayOrderId);
        }

        return $options;
    }
}
