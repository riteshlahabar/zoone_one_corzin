<?php

declare(strict_types=1);

namespace Modules\Customer\Shell\SignIn;

use Illuminate\Contracts\Session\Session;

/**
 * What a guest was putting in the basket when sign-in was asked for. Kept in
 * the server session only, one at a time, for a short while, and read once.
 * It proves nothing: ContinueAfterSignIn checks all of it again.
 */
final class PendingPurchase
{
    private const KEY = 'customer.pending_purchase';

    private const MINUTES = 45;

    public function __construct(private readonly Session $session) {}

    /**
     * Call after ReturnAfterSignIn, which clears any older purchase. A null
     * quantity is Buy Now on a product card (Cart\Support\BuyNow).
     */
    public function remember(int $itemId, ?int $optionId, ?int $quantity, bool $buyNow): void
    {
        $this->session->put(self::KEY, [
            'item' => $itemId,
            'option' => $optionId,
            'quantity' => $quantity,
            'buy' => $buyNow,
            'until' => now()->addMinutes(self::MINUTES)->getTimestamp(),
        ]);
    }

    public function isWaiting(): bool
    {
        $purchase = $this->session->get(self::KEY);

        return $purchase !== null && ! $this->hasExpired($purchase);
    }

    /**
     * The waiting purchase, removed as it is read.
     *
     * @return array{item: int, option: ?int, quantity: ?int, buy: bool, expired: bool}|null
     */
    public function take(): ?array
    {
        $purchase = $this->session->pull(self::KEY);

        return $purchase === null ? null : [
            'item' => $purchase['item'],
            'option' => $purchase['option'],
            'quantity' => $purchase['quantity'],
            'buy' => $purchase['buy'],
            'expired' => $this->hasExpired($purchase),
        ];
    }

    public function forget(): void
    {
        $this->session->forget(self::KEY);
    }

    /** @param array{until: int} $purchase */
    private function hasExpired(array $purchase): bool
    {
        return $purchase['until'] < now()->getTimestamp();
    }
}
