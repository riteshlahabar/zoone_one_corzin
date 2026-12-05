<?php

declare(strict_types=1);

namespace Modules\Customer\Account\Livewire;

use App\Models\Order;
use App\Models\User;
use App\Repositories\Contracts\AddressRepositoryContract;
use App\Repositories\Contracts\CartRepositoryContract;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\Support\IstDate;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Account → Dashboard: the signed-in customer's landing screen.
 *
 * Every number and every row comes from a repository method that already takes
 * the customer id, so the screen cannot read another account's orders, baskets
 * or addresses — there is no id on the route and none in this class.
 *
 * The design's four tiles are service bookings, offers and saved favourites.
 * None of those exists in the marketplace, and inventing a table for a tile
 * would be speculative, so the tiles show the four things the domain actually
 * knows: orders placed, baskets open, units waiting in them and addresses
 * saved. The upcoming-booking and picked-offers panels are gone for the same
 * reason.
 */
#[Layout('customer::layouts.app')]
#[Title('My Account — ZOONE ONE')]
final class AccountDashboard extends Component
{
    /** How many of the newest orders the "Recent orders" panel shows. */
    private const RECENT_ORDERS = 4;

    public function render(): View
    {
        $customer = $this->customer();
        $customerId = (int) $customer->id;

        return view('customer::account.dashboard', [
            'customer' => $customer,
            'today' => IstDate::date(IstDate::now()),
            'recentOrders' => $this->recentOrders($customerId),
            ...$this->counts($customerId),
        ]);
    }

    /** @return Collection<int, Order> */
    private function recentOrders(int $customerId): Collection
    {
        return app(OrderRepositoryContract::class)
            ->historyQuery($customerId)
            ->limit(self::RECENT_ORDERS)
            ->get();
    }

    /**
     * The four numbers worth a tile, each from a repository rather than a
     * query written here.
     *
     * @return array<string, int>
     */
    private function counts(int $customerId): array
    {
        $orders = app(OrderRepositoryContract::class);
        $carts = app(CartRepositoryContract::class);
        $addresses = app(AddressRepositoryContract::class);

        return [
            'orderCount' => $orders->historyQuery($customerId)->count(),
            'basketCount' => $carts->allForCustomer($customerId)->count(),
            'cartUnits' => $carts->unitsForCustomer($customerId),
            'addressCount' => $addresses->countForCustomer($customerId),
        ];
    }

    private function customer(): User
    {
        $customer = Auth::user();

        abort_if($customer === null, 403);

        return $customer;
    }
}
