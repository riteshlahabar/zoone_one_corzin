<?php

declare(strict_types=1);

namespace Modules\Customer\TableBooking\Support;

use Illuminate\Contracts\Session\Session;

/**
 * The table choices a guest made before signing in, already checked again by
 * ContinueHeldTable, handed to the table form for the next page only (like
 * the sign-in notice). Ids and counts only: the form reads the menu, the
 * prices and the free times itself, and PlaceTableBookingAction checks all
 * of it once more.
 */
final class KeptTableChoices
{
    private const KEY = 'customer.table_booking_kept';

    public function __construct(private readonly Session $session) {}

    /**
     * @param  array{date: string, time: string, guests: int, table: ?int, tableTitle: string, food: bool, plates: array<int, int>}  $choices
     * @param  array<string, string>  $errors  form field => why it changed
     */
    public function keep(int $storeId, array $choices, array $errors): void
    {
        $this->session->flash(self::KEY, ['store' => $storeId, ...$choices, 'errors' => $errors]);
    }

    /** @return array{date: string, time: string, guests: int, table: ?int, tableTitle: string, food: bool, plates: array<int, int>, errors: array<string, string>}|null */
    public function for(int $storeId): ?array
    {
        $kept = $this->session->get(self::KEY);

        return is_array($kept) && $kept['store'] === $storeId ? $kept : null;
    }
}
