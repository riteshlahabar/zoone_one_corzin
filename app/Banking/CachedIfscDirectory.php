<?php

declare(strict_types=1);

namespace App\Banking;

use App\Banking\Contracts\IfscDirectory;
use App\Banking\Razorpay\RazorpayIfscClient;
use App\Models\SellerBankAccount;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * Answers from the cache where it can, and limits how often one seller can
 * make the server ask outside. A failed lookup is never cached, so the next
 * try is a real one.
 */
final class CachedIfscDirectory implements IfscDirectory
{
    public function __construct(
        private readonly RazorpayIfscClient $client,
        private readonly Cache $cache,
        private readonly RateLimiter $limiter,
        private readonly int $lookupsPerMinute,
        private readonly int $foundDays,
        private readonly int $notFoundMinutes,
    ) {}

    public function find(string $ifsc, string $requester): IfscLookup
    {
        // Checked before it becomes part of a URL or a cache key.
        if (preg_match(SellerBankAccount::IFSC_PATTERN.'D', $ifsc) !== 1) {
            return IfscLookup::unavailable();
        }

        $key = 'ifsc:'.$ifsc;
        $cached = IfscLookup::fromCache($this->cache->get($key));

        if ($cached !== null) {
            return $cached;
        }

        $limit = 'ifsc:lookups:'.sha1($requester);

        if ($this->limiter->tooManyAttempts($limit, $this->lookupsPerMinute)) {
            return IfscLookup::unavailable();
        }

        $this->limiter->hit($limit, 60);
        $lookup = $this->client->fetch($ifsc);

        match ($lookup->status) {
            IfscStatus::Found => $this->cache->put($key, $lookup->toArray(), now()->addDays($this->foundDays)),
            IfscStatus::NotFound => $this->cache->put($key, $lookup->toArray(), now()->addMinutes($this->notFoundMinutes)),
            IfscStatus::Unavailable => null,
        };

        return $lookup;
    }
}
