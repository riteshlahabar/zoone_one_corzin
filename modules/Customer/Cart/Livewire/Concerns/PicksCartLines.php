<?php

declare(strict_types=1);

namespace Modules\Customer\Cart\Livewire\Concerns;

use App\Actions\Cart\SelectCartLinesAction;
use App\Repositories\Contracts\CartRepositoryContract;

/**
 * The tick boxes: which products go to the next checkout. The browser sends
 * the wanted state, not a toggle, so a double click cannot flip it back.
 *
 * Every id goes through CartRepository's customer-scoped lookup first
 * (ownLine() for a line), so another account's line or cart id is a 404.
 *
 * Requires the host component to provide customerId() and ownLine():
 * CartPage, through EditsCartLines, does.
 */
trait PicksCartLines
{
    public function pickLine(int $lineId, bool $selected): void
    {
        app(SelectCartLinesAction::class)->line($this->ownLine($lineId), $selected);
    }

    /** The store's "select all" box. */
    public function pickBasket(int $cartId, bool $selected): void
    {
        $cart = app(CartRepositoryContract::class)
            ->findForCustomer($cartId, $this->customerId());

        abort_if($cart === null, 404);

        app(SelectCartLinesAction::class)->basket($cart, $selected);
    }
}
