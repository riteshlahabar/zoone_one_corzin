<?php

declare(strict_types=1);

namespace Modules\Customer\Shell\SignIn;

use Illuminate\Contracts\Session\Session;

/**
 * The booking a guest had chosen when Book asked them to sign in: a service
 * (package, date and time) or a restaurant table (date, time, guests, which
 * table, table only or with dishes). Kept in the server session only, one at a time, for
 * a short while, and read once. It proves nothing: ContinueHeldBooking checks
 * the service, the table and the dishes again.
 */
final class PendingBooking
{
    private const KEY = 'customer.pending_booking';

    private const MINUTES = 45;

    public function __construct(private readonly Session $session) {}

    /** Call after ReturnAfterSignIn, which clears any older errand. */
    public function remember(int $serviceId, int $packageId, string $startsAt): void
    {
        $this->hold(['service' => $serviceId, 'package' => $packageId, 'starts_at' => $startsAt]);
    }

    /**
     * Call after ReturnAfterSignIn, which clears any older errand.
     *
     * @param  string  $tableTitle  how the page named the table, only to say which one is gone
     * @param  array<int, int>  $plates  item id => plates
     * @param  array<int, string>  $dishNames  item id => the menu's name, only to say which dish is gone
     */
    public function rememberTable(int $storeId, string $date, string $time, int $guests, int $tableId, string $tableTitle, bool $withFood, array $plates, array $dishNames): void
    {
        $this->hold([
            'table' => $storeId, 'date' => $date, 'time' => $time, 'guests' => $guests,
            'dining_table' => $tableId, 'dining_table_title' => $tableTitle,
            'food' => $withFood, 'plates' => $plates, 'names' => $dishNames,
        ]);
    }

    public function isWaiting(): bool
    {
        $booking = $this->session->get(self::KEY);

        return $booking !== null && $booking['until'] >= now()->getTimestamp();
    }

    /**
     * The waiting booking, removed as it is read. A table carries `table`
     * (the store id) and `dining_table` (the one chosen), a service carries `service`.
     *
     * @return array<string, mixed>|null
     */
    public function take(): ?array
    {
        $booking = $this->session->pull(self::KEY);

        if ($booking === null) {
            return null;
        }

        $expired = $booking['until'] < now()->getTimestamp();

        return isset($booking['table']) ? [
            'table' => (int) $booking['table'],
            'date' => (string) $booking['date'],
            'time' => (string) $booking['time'],
            'guests' => (int) $booking['guests'],
            // Held before customers chose the table: there is none yet.
            'dining_table' => isset($booking['dining_table']) ? (int) $booking['dining_table'] : null,
            'dining_table_title' => (string) ($booking['dining_table_title'] ?? ''),
            'food' => (bool) $booking['food'],
            'plates' => array_map('intval', (array) $booking['plates']),
            'names' => array_map('strval', (array) $booking['names']),
            'expired' => $expired,
        ] : [
            'service' => (int) $booking['service'],
            'package' => (int) $booking['package'],
            'starts_at' => (string) $booking['starts_at'],
            'expired' => $expired,
        ];
    }

    public function forget(): void
    {
        $this->session->forget(self::KEY);
    }

    /** @param  array<string, mixed>  $choices */
    private function hold(array $choices): void
    {
        $this->session->put(self::KEY, [...$choices, 'until' => now()->addMinutes(self::MINUTES)->getTimestamp()]);
    }
}
