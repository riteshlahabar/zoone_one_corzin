<?php

declare(strict_types=1);

namespace Tests\Smoke\Payment;

use App\Payment\Contracts\PaymentGateway;
use App\Payment\Gateways\RazorpayGateway;
use App\Payment\Gateways\SimulatedGateway;
use App\Payment\OnlinePayments;
use App\Payment\PaymentMode;
use App\Payment\Razorpay\RazorpayClient;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * USE_RAZORPAY in .env: true is Razorpay, false is the test window, and left
 * out PAYMENT_DRIVER decides as before. The real config file is read each time.
 *
 *   php artisan test --filter=UseRazorpaySwitchSmokeTest
 */
final class UseRazorpaySwitchSmokeTest extends TestCase
{
    private const NAMES = ['USE_RAZORPAY', 'PAYMENT_DRIVER', 'RAZORPAY_KEY_ID', 'RAZORPAY_KEY_SECRET'];

    /** @var array<string, array{mixed, mixed, string|false}> */
    private array $before = [];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NAMES as $name) {
            $this->before[$name] = [$_SERVER[$name] ?? null, $_ENV[$name] ?? null, getenv($name)];
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->before as $name => [$server, $env, $put]) {
            $this->forget($name);
            $server === null ?: $_SERVER[$name] = $server;
            $env === null ?: $_ENV[$name] = $env;
            $put === false ?: putenv("{$name}={$put}");
        }

        parent::tearDown();
    }

    #[TestWith(['true'])]
    #[TestWith(['TRUE'])]
    #[TestWith(['1'])]
    #[TestWith(['"true"'])]
    #[TestWith([' true '])]
    public function test_true_is_razorpay_whatever_payment_driver_says(string $value): void
    {
        foreach (['offline', 'simulated', 'razorpay'] as $driver) {
            $this->assertSame(RazorpayGateway::KEY, $this->driver(['USE_RAZORPAY' => $value, 'PAYMENT_DRIVER' => $driver]));
        }
    }

    #[TestWith(['false'])]
    #[TestWith(['False'])]
    #[TestWith(['0'])]
    #[TestWith(['"false"'])]
    #[TestWith(["'0'"])]
    #[TestWith([' false '])]
    public function test_false_is_the_test_window_whatever_payment_driver_says(string $value): void
    {
        foreach (['offline', 'simulated', 'razorpay'] as $driver) {
            $this->assertSame(SimulatedGateway::KEY, $this->driver(['USE_RAZORPAY' => $value, 'PAYMENT_DRIVER' => $driver]));
        }
    }

    #[TestWith([[]])]
    #[TestWith([['USE_RAZORPAY' => '']])]
    #[TestWith([['USE_RAZORPAY' => '  ']])]
    public function test_missing_or_empty_leaves_payment_driver_in_charge(array $env): void
    {
        foreach (['offline', 'simulated', 'razorpay'] as $driver) {
            $this->assertSame($driver, $this->driver([...$env, 'PAYMENT_DRIVER' => $driver]));
        }

        $this->assertSame('offline', $this->driver($env));
    }

    /** A typing mistake must never let customers order without paying. */
    #[TestWith(['flase'])]
    #[TestWith(['ture'])]
    #[TestWith(['simulated'])]
    #[TestWith(['2'])]
    public function test_an_unknown_value_is_never_the_test_window(string $value): void
    {
        foreach (['offline', 'simulated', 'razorpay'] as $driver) {
            $this->assertSame(RazorpayGateway::KEY, $this->driver(['USE_RAZORPAY' => $value, 'PAYMENT_DRIVER' => $driver]));
        }
    }

    public function test_the_whole_app_follows_the_switch(): void
    {
        $keys = ['RAZORPAY_KEY_ID' => 'rzp_test_switch', 'RAZORPAY_KEY_SECRET' => 'made-up'];

        $this->boot(['USE_RAZORPAY' => 'false', ...$keys]);
        $this->assertInstanceOf(SimulatedGateway::class, app(PaymentGateway::class));
        $this->assertTrue(app(OnlinePayments::class)->available());
        $this->assertSame(PaymentMode::Simulated, app(OnlinePayments::class)->mode());
        $this->assertArrayHasKey('simulated', app(OnlinePayments::class)->checkoutOptions('sim_order_1', 10000, 'Test'));

        $this->boot(['USE_RAZORPAY' => 'true', ...$keys]);
        $this->assertInstanceOf(RazorpayGateway::class, app(PaymentGateway::class));
        $this->assertTrue(app(OnlinePayments::class)->available());
        $this->assertSame(PaymentMode::Test, app(OnlinePayments::class)->mode());
        $options = app(OnlinePayments::class)->checkoutOptions('order_1', 10000, 'Test');
        $this->assertSame('rzp_test_switch', $options['key']);
        $this->assertArrayNotHasKey('simulated', $options);
    }

    /** As PAYMENT_DRIVER=razorpay without keys: online payment is not offered, and nothing is simulated. */
    public function test_true_without_keys_offers_no_online_payment(): void
    {
        $this->boot(['USE_RAZORPAY' => 'true', 'PAYMENT_DRIVER' => 'simulated']);

        $this->assertInstanceOf(RazorpayGateway::class, app(PaymentGateway::class));
        $this->assertFalse(app(OnlinePayments::class)->available());
        $this->assertFalse(app(OnlinePayments::class)->isSimulated());
        $this->assertSame(PaymentMode::KeysMissing, app(OnlinePayments::class)->mode());
    }

    /** @param  array<string, string>  $env */
    private function boot(array $env): void
    {
        config(['payment' => $this->config($env)]);

        foreach ([RazorpayClient::class, PaymentGateway::class] as $made) {
            app()->forgetInstance($made);
        }
    }

    /** @param  array<string, string>  $env */
    private function driver(array $env): string
    {
        return $this->config($env)['driver'];
    }

    /**
     * @param  array<string, string>  $env  the .env of the moment; a name left out is missing
     * @return array<string, mixed>
     */
    private function config(array $env): array
    {
        foreach (self::NAMES as $name) {
            $this->forget($name);
        }

        foreach ($env as $name => $value) {
            $_SERVER[$name] = $value;
        }

        return require config_path('payment.php');
    }

    private function forget(string $name): void
    {
        unset($_SERVER[$name], $_ENV[$name]);
        putenv($name);
    }
}
