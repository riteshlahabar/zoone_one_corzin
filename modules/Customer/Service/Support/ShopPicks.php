<?php

declare(strict_types=1);

namespace Modules\Customer\Service\Support;

use App\Actions\Cart\AddServicesToCartAction;
use App\Actions\Cart\RemoveServicesFromCartAction;
use App\Enums\UserRole;
use App\Repositories\Contracts\CartServiceRepositoryContract;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Auth;

/**
 * The services a customer added, per shop, to book them together: the one
 * list behind the shop page's bar, the cart page and the cart icon.
 *
 * A signed-in customer's list is saved with their account and stays until
 * each service is booked or removed. A guest's is GuestPicks, and joins the
 * saved list as soon as they are signed in. Ids and names only: PickedServices
 * reads every service afresh, and the name is kept only to say which one is gone.
 *
 * A service can also be added from a card on another page. What the customer
 * has to be told about it waits here for the shop's page, which opens next.
 */
final class ShopPicks
{
    private const OPENED = 'customer.shop_picks_opened';

    private const NOTE = 'customer.shop_picks_note';

    public function __construct(
        private readonly Session $session,
        private readonly GuestPicks $guest,
        private readonly CartServiceRepositoryContract $saved,
        private readonly AddServicesToCartAction $add,
        private readonly RemoveServicesFromCartAction $remove,
    ) {}

    /** @return array<int, array<int, string>> shop id => service id => name, in the order they were added */
    public function all(): array
    {
        $customerId = $this->customerId();

        return $customerId === null ? $this->guest->all() : $this->saved->namesForCustomer($customerId);
    }

    /** @return array<int, string> service id => name, in the order they were added */
    public function of(int $shopId): array
    {
        return $this->all()[$shopId] ?? [];
    }

    /** For the number on the header's cart icon, which only a customer has: one count, no service loaded. */
    public function countForCustomer(): int
    {
        $customerId = $this->customerId();

        return $customerId === null ? 0 : $this->saved->countForCustomer($customerId);
    }

    /** Only a guest's list ends by itself. */
    public function hasExpired(int $shopId): bool
    {
        return $this->customerId() === null && $this->guest->hasExpired($shopId);
    }

    /**
     * Writes only what differs from the list as it was read, so a service
     * added meanwhile on another tab or phone stays.
     *
     * @param  array<int, string>  $before  service id => name, from of()
     * @param  array<int, string>  $services  service id => name
     */
    public function keep(int $shopId, array $before, array $services): void
    {
        $customerId = $this->customerId();

        if ($customerId === null) {
            $this->guest->keep($shopId, $services);

            return;
        }

        $this->remove->handle($customerId, array_keys(array_diff_key($before, $services)));
        $this->add->handle($customerId, array_keys(array_diff_key($services, $before)));
    }

    /** @param list<int> $serviceIds booked or removed; one that is not in this list changes nothing */
    public function takeOut(int $shopId, array $serviceIds): void
    {
        // A guest's expired list is left for PickedServices to report.
        if (! $this->hasExpired($shopId)) {
            $before = $this->of($shopId);
            $this->keep($shopId, $before, array_diff_key($before, array_flip($serviceIds)));
        }
    }

    /**
     * The booking page of this service was opened with them; null when with
     * none of them. That page and this list show the same services until the
     * list changes anywhere else.
     */
    public function openedIn(int $shopId, ?int $serviceId): void
    {
        $opened = (array) $this->session->get(self::OPENED, []);
        unset($opened[$shopId]);

        if ($serviceId !== null) {
            $opened[$shopId] = $this->opening($serviceId, $this->of($shopId));
        }

        $this->session->put(self::OPENED, $opened);
    }

    /**
     * The services now ticked on a booking page. Ignored when that page was
     * not opened with this list.
     *
     * @param  array<int, string>  $services  service id => name, the opened one first
     * @return bool whether the list changed
     */
    public function follow(int $shopId, int $serviceId, array $services): bool
    {
        $before = $this->of($shopId);
        $opened = $this->session->get(self::OPENED, [])[$shopId] ?? null;

        if ($before === [] || $opened !== $this->opening($serviceId, $before)) {
            return false;
        }

        $this->keep($shopId, $before, $services);
        $this->openedIn($shopId, $serviceId);

        return array_diff_key($before, $services) !== [] || array_diff_key($services, $before) !== [];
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

    /**
     * @param  array<int, string>  $services
     * @return array{service: int, with: list<int>}
     */
    private function opening(int $serviceId, array $services): array
    {
        $with = array_keys($services);
        sort($with);

        return ['service' => $serviceId, 'with' => $with];
    }

    /** Null for a guest. What was added before signing in joins the saved list here, after what is in it. */
    private function customerId(): ?int
    {
        $user = Auth::user();

        if ($user?->role !== UserRole::Customer) {
            return null;
        }

        $this->add->handle((int) $user->id, $this->guest->take());

        return (int) $user->id;
    }
}
