<?php

declare(strict_types=1);

namespace App\Support\ItemViews;

use App\Support\IstDate;
use Illuminate\Contracts\Session\Session;

/**
 * The items this visitor already opened today, kept in their own session so
 * no IP address or other personal detail is stored. A new IST day starts over.
 */
final class ItemsSeenToday
{
    public const SESSION_KEY = 'customer.items_seen';

    /** Past this many in a day nothing more counts: it is a crawler, and the session stays small. */
    public const MAX_PER_DAY = 200;

    public function __construct(private readonly Session $session) {}

    /** Marks the item as seen; true only the first time today. */
    public function markFirstToday(int $itemId): bool
    {
        $today = IstDate::today()->toDateString();
        $seen = $this->session->get(self::SESSION_KEY);
        $ids = is_array($seen) && ($seen['day'] ?? null) === $today ? (array) ($seen['ids'] ?? []) : [];

        if (in_array($itemId, $ids, true) || count($ids) >= self::MAX_PER_DAY) {
            return false;
        }

        $this->session->put(self::SESSION_KEY, ['day' => $today, 'ids' => [...$ids, $itemId]]);

        return true;
    }
}
