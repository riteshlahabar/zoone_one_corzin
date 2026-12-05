<?php

declare(strict_types=1);

namespace App\Payment;

use App\Payment\Contracts\PaymentGateway;
use App\Payment\Gateways\OfflineGateway;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

/**
 * Binds the one payment gateway. The only file in the application allowed to
 * name a driver class — everything else asks for the contract.
 */
class PaymentServiceProvider extends ServiceProvider
{
    /** @var array<string, class-string<PaymentGateway>> */
    private array $drivers = [
        OfflineGateway::KEY => OfflineGateway::class,
    ];

    public function register(): void
    {
        $this->app->singleton(PaymentGateway::class, function (): PaymentGateway {
            $key = (string) config('payment.driver');

            if (! isset($this->drivers[$key])) {
                throw new InvalidArgumentException(
                    "Unknown payment driver [{$key}]. Known: ".implode(', ', array_keys($this->drivers)).'.'
                );
            }

            return $this->app->make($this->drivers[$key]);
        });
    }

    /** @return list<class-string> */
    public function provides(): array
    {
        return [PaymentGateway::class];
    }
}
