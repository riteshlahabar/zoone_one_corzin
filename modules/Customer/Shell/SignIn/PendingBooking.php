<?php

declare(strict_types=1);

namespace Modules\Customer\Shell\SignIn;

use Illuminate\Contracts\Session\Session;

/**
 * The service booking a guest had chosen (package, date and time) when Book
 * Now asked them to sign in. Kept in the server session only, one at a time,
 * for a short while, and read once. It proves nothing: ContinueHeldBooking
 * checks the service, the package and the slot again.
 */
final class PendingBooking
{
    private const KEY = 'customer.pending_booking';

    private const MINUTES = 45;

    public function __construct(private readonly Session $session) {}

    /** Call after ReturnAfterSignIn, which clears any older errand. */
    public function remember(int $serviceId, int $packageId, string $startsAt): void
    {
        $this->session->put(self::KEY, [
            'service' => $serviceId,
            'package' => $packageId,
            'starts_at' => $startsAt,
            'until' => now()->addMinutes(self::MINUTES)->getTimestamp(),
        ]);
    }

    public function isWaiting(): bool
    {
        $booking = $this->session->get(self::KEY);

        return $booking !== null && $booking['until'] >= now()->getTimestamp();
    }

    /**
     * The waiting booking, removed as it is read.
     *
     * @return array{service: int, package: int, starts_at: string, expired: bool}|null
     */
    public function take(): ?array
    {
        $booking = $this->session->pull(self::KEY);

        return $booking === null ? null : [
            'service' => (int) $booking['service'],
            'package' => (int) $booking['package'],
            'starts_at' => (string) $booking['starts_at'],
            'expired' => $booking['until'] < now()->getTimestamp(),
        ];
    }

    public function forget(): void
    {
        $this->session->forget(self::KEY);
    }
}
