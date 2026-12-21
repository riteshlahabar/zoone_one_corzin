<?php

declare(strict_types=1);

namespace Modules\Customer\Shell;

use Illuminate\Contracts\Session\Session;

/**
 * A coupon code carried in the session from a store link (`/stores/{id}?coupon=CODE`)
 * to that store's basket or booking review, where it is applied once through
 * the normal checks and then forgotten. Only a well-formed code is kept; it
 * proves nothing — the code is validated when it is applied.
 */
final class PendingCoupon
{
    private const KEY = 'pending_coupons';

    public function __construct(private readonly Session $session) {}

    public function remember(int $sellerId, mixed $code): void
    {
        $code = strtoupper(trim((string) $code));

        if (preg_match('/^[A-Z0-9]{4,20}$/', $code) !== 1) {
            return;
        }

        $all = (array) $this->session->get(self::KEY, []);
        $all[$sellerId] = $code;
        // A handful at most: one per store link followed.
        $this->session->put(self::KEY, array_slice($all, -10, null, true));
    }

    /** The waiting code for this store, left where it is — for showing it as chosen. */
    public function peek(int $sellerId): ?string
    {
        $code = ((array) $this->session->get(self::KEY, []))[$sellerId] ?? null;

        return $code === null ? null : (string) $code;
    }

    /** The waiting code for this store, removed as it is read. */
    public function take(int $sellerId): ?string
    {
        $all = (array) $this->session->get(self::KEY, []);
        $code = $all[$sellerId] ?? null;

        if ($code !== null) {
            unset($all[$sellerId]);
            $this->session->put(self::KEY, $all);
        }

        return $code === null ? null : (string) $code;
    }
}
