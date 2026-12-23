<?php

declare(strict_types=1);

namespace Modules\Customer\TableBooking\Livewire\Concerns;

use App\Models\CartLine;
use App\Models\Item;
use App\Repositories\Contracts\CartRepositoryContract;
use App\Repositories\Contracts\TableFoodMenuRepositoryContract;
use App\Support\Money;
use App\Support\OrderQuantityLimit;
use App\TableBooking\TableAvailability;
use App\TableBooking\TableSlotOptions;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;

/**
 * "Table only" or "Table + order food now", and the plates of each dish.
 * Only item ids and plate counts live in the browser; the menu, its prices
 * and every total are read on the server on each render, and the booking
 * action prices it all again.
 */
trait OrdersFood
{
    public const TABLE_ONLY = TableSlotOptions::TABLE_ONLY;

    public const WITH_FOOD = TableSlotOptions::WITH_FOOD;

    public string $order = self::TABLE_ONLY;

    /** @var array<int|string, int|string> item id => plates */
    public array $plates = [];

    /** @var list<int> dishes that came from the basket: they leave it once paid */
    #[Locked]
    public array $cartItemIds = [];

    /** From the basket's "Book a table": food chosen, the ticked dishes of this store filled in. */
    private function fillFromCart(int $sellerId): void
    {
        $cart = app(CartRepositoryContract::class)->findForStore((int) Auth::id(), $sellerId);
        $menu = $this->menu();
        $this->order = self::WITH_FOOD;

        foreach ($cart?->lines ?? [] as $line) {
            /** @var CartLine $line */
            $item = $menu->get((int) $line->item_id);

            if (($line->selected ?? true) && $item !== null) {
                $this->plates[(int) $line->item_id] = min((int) $line->quantity, OrderQuantityLimit::for($item));
                $this->cartItemIds[] = (int) $line->item_id;
            }
        }
    }

    public function updatedOrder(): void
    {
        $this->resetValidation(['order', 'dishes', 'payment']);
    }

    public function addPlate(int $itemId): void
    {
        $now = (int) ($this->plates[$itemId] ?? 0);
        $item = $this->menu()->get($itemId);

        if ($item !== null && $now < OrderQuantityLimit::for($item)) {
            $this->plates[$itemId] = $now + 1;
            $this->resetValidation('dishes');
        }
    }

    public function removePlate(int $itemId): void
    {
        $now = (int) ($this->plates[$itemId] ?? 0);
        $now > 1 ? $this->plates[$itemId] = $now - 1 : $this->forgetPlate($itemId);
    }

    private function forgetPlate(int $itemId): void
    {
        unset($this->plates[$itemId]);
    }

    private function withFood(): bool
    {
        return $this->order === self::WITH_FOOD;
    }

    /** @return Collection<int, Item> */
    private function menu(): Collection
    {
        return app(TableFoodMenuRepositoryContract::class)->forSeller($this->storeId);
    }

    /** @return array<string, list<string>> */
    private function foodRules(): array
    {
        return [
            'order' => ['required', 'in:'.self::TABLE_ONLY.','.self::WITH_FOOD],
            'plates' => ['array', 'max:200'],
            'plates.*' => ['integer', 'between:0,'.CartLine::MAX_QUANTITY],
        ];
    }

    /** @return array<string, string> */
    private function foodMessages(): array
    {
        return [
            'order.required' => 'Choose table only, or table with food.',
            'order.in' => 'Choose table only, or table with food.',
            'plates.*.integer' => 'Plates must be a whole number.',
            'plates.*.between' => 'Order between 1 and '.CartLine::MAX_QUANTITY.' plates of a dish.',
        ];
    }

    /** @return array<string, mixed> what the form shows: the menu, the food total and the table's charge */
    private function foodView(Collection $menu, ?TableAvailability $availability): array
    {
        $food = Money::zero();

        foreach ($this->plates as $itemId => $count) {
            $item = $menu->get((int) $itemId);
            $food = $item === null ? $food : $food->add($item->price()->multiply(max(0, (int) $count)));
        }

        $table = $availability?->notice === null ? ($availability->times[$this->time]['table'] ?? null) : null;

        return [
            'menu' => $menu,
            'foodTotal' => $food,
            'charge' => $table?->bookingCharge(),
        ];
    }
}
