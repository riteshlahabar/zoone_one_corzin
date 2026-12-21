<?php

declare(strict_types=1);

namespace App\Banking;

use App\Banking\Contracts\IfscDirectory;
use App\Banking\Razorpay\RazorpayIfscClient;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Support\ServiceProvider;

/** Binds IfscDirectory from config/banking.php. */
final class BankingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(IfscDirectory::class, fn ($app): IfscDirectory => new CachedIfscDirectory(
            new RazorpayIfscClient(
                $app->make(Http::class),
                (string) config('banking.ifsc.url'),
                (int) config('banking.ifsc.timeout', 4),
            ),
            $app->make(Cache::class),
            $app->make(RateLimiter::class),
            (int) config('banking.ifsc.lookups_per_minute', 10),
            (int) config('banking.ifsc.found_cache_days', 30),
            (int) config('banking.ifsc.not_found_cache_minutes', 10),
        ));
    }
}
