<?php

declare(strict_types=1);

namespace Modules\Customer\Service\Support;

use Illuminate\Contracts\Session\Session;
use Modules\Customer\Shell\SignIn\PendingBooking;

/**
 * The services a customer added on a shop's page, to book them together.
 * Held in the session per shop, as long as a guest's booking is held
 * (PendingBooking), counted from the last time the shop page was used. Ids
 * and names only: PickedServices reads every service afresh, and the name is
 * kept only to say which one is gone.
 *
 * `booking` is the service whose booking page was opened with them. That page
 * and this list show the same services until the list changes on the shop page.
 *
 * A service can also be added from a card on another page. What the customer
 * has to be told about it waits here for the shop's page, which opens next.
 */
final class ShopPicks
{
    private const KEY = 'customer.shop_picks';

    private const NOTE = 'customer.shop_picks_note';

    public function __construct(private readonly Session $session) {}

    /** @return array<int, string> service id => name, in the order they were added */
    public function of(int $shopId): array
    {
        $entry = $this->entry($shopId);

        return $entry === null || $this->isOver($entry) ? [] : $entry['services'];
    }

    public function hasExpired(int $shopId): bool
    {
        $entry = $this->entry($shopId);

        return $entry !== null && $this->isOver($entry);
    }

    /** @param array<int, string> $services service id => name */
    public function keep(int $shopId, array $services): void
    {
        $booking = $this->entry($shopId)['booking'] ?? null;
        $this->store($shopId, $services, $services === $this->of($shopId) ? $booking : null);
    }

    public function drop(int $shopId, int $serviceId): void
    {
        // An expired list is left for PickedServices to report.
        if (! $this->hasExpired($shopId)) {
            $this->keep($shopId, array_diff_key($this->of($shopId), [$serviceId => true]));
        }
    }

    /** The booking page of this service was opened with them; null when with none of them. */
    public function openedIn(int $shopId, ?int $serviceId): void
    {
        $this->store($shopId, $this->of($shopId), $serviceId);
    }

    /**
     * The services now ticked on a booking page. Ignored when that page was
     * not opened with this list.
     *
     * @param  array<int, string>  $services  service id => name, the opened one first
     */
    public function follow(int $shopId, int $serviceId, array $services): void
    {
        if ($this->of($shopId) !== [] && $this->entry($shopId)['booking'] === $serviceId) {
            $this->store($shopId, $services, $serviceId);
        }
    }

    public function forget(int $shopId): void
    {
        $this->store($shopId, [], null);
    }

    /** @param list<string> $said for the shop's page, the newest press only */
    public function leaveNote(int $shopId, array $said): void
    {
        $this->session->put(self::NOTE, ['shop' => $shopId, 'said' => $said]);
    }

    /** @return list<string> read once */
    public function takeNote(int $shopId): array
    {
        return ($this->session->get(self::NOTE)['shop'] ?? null) === $shopId ? $this->session->pull(self::NOTE)['said'] : [];
    }

    /** @param array<int, string> $services */
    private function store(int $shopId, array $services, ?int $booking): void
    {
        // Other shops' old lists are cleared out here, so they cannot pile up.
        $all = array_filter((array) $this->session->get(self::KEY, []), fn (array $entry): bool => ! $this->isOver($entry));
        unset($all[$shopId]);

        if ($services !== []) {
            $all[$shopId] = [
                'services' => $services,
                'booking' => $booking,
                'until' => now()->addMinutes(PendingBooking::MINUTES)->getTimestamp(),
            ];
        }

        $this->session->put(self::KEY, $all);
    }

    /** @return ?array{services: array<int, string>, booking: ?int, until: int} */
    private function entry(int $shopId): ?array
    {
        return $this->session->get(self::KEY, [])[$shopId] ?? null;
    }

    /** @param array{until: int} $entry */
    private function isOver(array $entry): bool
    {
        return $entry['until'] < now()->getTimestamp();
    }
}
