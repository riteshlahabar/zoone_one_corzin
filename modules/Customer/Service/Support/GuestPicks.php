<?php

declare(strict_types=1);

namespace Modules\Customer\Service\Support;

use Illuminate\Contracts\Session\Session;
use Modules\Customer\Shell\SignIn\PendingBooking;

/**
 * The services a guest added, in the session per shop, as long as a guest's
 * booking is held (PendingBooking), counted from the last time the shop page
 * was used. Only ShopPicks uses it.
 */
final class GuestPicks
{
    private const KEY = 'customer.shop_picks';

    public function __construct(private readonly Session $session) {}

    /** @return array<int, array<int, string>> shop id => service id => name, in the order they were added */
    public function all(): array
    {
        return array_map(fn (array $entry): array => $entry['services'], $this->kept());
    }

    public function hasExpired(int $shopId): bool
    {
        $entry = $this->entries()[$shopId] ?? null;

        return $entry !== null && $this->isOver($entry);
    }

    /** @param array<int, string> $services service id => name */
    public function keep(int $shopId, array $services): void
    {
        // Other shops' old lists are cleared out here, so they cannot pile up.
        $all = $this->kept();
        unset($all[$shopId]);

        if ($services !== []) {
            $all[$shopId] = [
                'services' => $services,
                'until' => now()->addMinutes(PendingBooking::MINUTES)->getTimestamp(),
            ];
        }

        $this->session->put(self::KEY, $all);
    }

    /** @return list<int> every service still kept, removed as it is read */
    public function take(): array
    {
        $ids = array_merge(...array_map(array_keys(...), array_values($this->all())));
        $this->session->forget(self::KEY);

        return $ids;
    }

    /** @return array<int, array{services: array<int, string>, until: int}> */
    private function kept(): array
    {
        return array_filter($this->entries(), fn (array $entry): bool => ! $this->isOver($entry));
    }

    /** @return array<int, array{services: array<int, string>, until: int}> */
    private function entries(): array
    {
        return (array) $this->session->get(self::KEY, []);
    }

    /** @param array{until: int} $entry */
    private function isOver(array $entry): bool
    {
        return $entry['until'] < now()->getTimestamp();
    }
}
