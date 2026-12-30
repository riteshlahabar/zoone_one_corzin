<?php

declare(strict_types=1);

namespace Modules\Customer\Cart\Livewire\Concerns;

use App\Actions\Cart\ClearCartAction;
use App\Actions\Cart\RemoveCartLineAction;
use App\Actions\Cart\UpdateCartLineAction;
use App\Exceptions\CartLineDeniedException;
use App\Models\CartLine;
use App\Repositories\Contracts\CartRepositoryContract;
use Illuminate\Validation\ValidationException;
use Modules\Customer\Shell\Livewire\CartLink;

/**
 * The write side of the basket screen: three Actions, and not one line of
 * domain logic of its own.
 *
 * Every id here arrives from the browser, so every id goes through
 * CartRepository's customer-scoped lookup first. findLineForCustomer() and
 * findForCustomer() both join on the cart's customer_id, which makes another
 * account's line or cart id match nothing — a 404, never a row and never a 403
 * that would confirm the record exists.
 *
 * Requires the host component to provide customerId() and $quantities:
 * CartPage does.
 */
trait EditsCartLines
{
    /** Livewire hook for the quantity input. $key is the cart line id. */
    public function updatedQuantities(mixed $value, string $key): void
    {
        $this->saveQuantity((int) $key);
    }

    public function stepUp(int $lineId): void
    {
        $this->step($lineId, 1);
    }

    public function stepDown(int $lineId): void
    {
        $this->step($lineId, -1);
    }

    public function removeLine(int $lineId): void
    {
        $line = $this->ownLine($lineId);
        $name = (string) $line->item->name;

        app(RemoveCartLineAction::class)->handle($line);
        $this->recountHeader();

        unset($this->quantities[$lineId]);
        $this->resetValidation();
        $this->toast("{$name} removed from your cart.");
    }

    public function clearBasket(int $cartId): void
    {
        $cart = app(CartRepositoryContract::class)
            ->findForCustomer($cartId, $this->customerId());

        abort_if($cart === null, 404);

        $store = (string) $cart->seller->store_name;

        app(ClearCartAction::class)->handle($cart);
        $this->recountHeader();

        $this->resetValidation();
        $this->toast("Your {$store} basket is now empty.");
    }

    /**
     * The − and + buttons. They step from the STORED quantity, not from
     * whatever is in the input, so a half-typed value cannot be compounded.
     */
    private function step(int $lineId, int $by): void
    {
        $line = $this->ownLine($lineId);

        $this->quantities[$lineId] = max(
            1,
            min(CartLine::MAX_QUANTITY, (int) $line->quantity + $by),
        );

        $this->saveQuantity($lineId);
    }

    /**
     * Validates the one field that changed, then delegates. Two layers on
     * purpose: the field rules speak to the person, and the Action refuses
     * anything out of range whatever the screen sent.
     */
    private function saveQuantity(int $lineId): void
    {
        $field = "quantities.{$lineId}";

        try {
            $this->validateOnly($field);
        } catch (ValidationException $e) {
            $this->dispatch('crud-focus-invalid', field: $field);

            throw $e;
        }

        $line = $this->ownLine($lineId);

        try {
            app(UpdateCartLineAction::class)->handle($line, (int) $this->quantities[$lineId]);
        } catch (CartLineDeniedException $e) {
            // Put the stored quantity back, so the basket on screen is the
            // basket in the database, and say why in the field's own message.
            $this->quantities[$lineId] = (int) $line->refresh()->quantity;
            $this->addError($field, $e->getMessage());
            $this->dispatch('crud-focus-invalid', field: $field);
        }
    }

    /** The ONE lookup this screen uses for a line id that came from a click. */
    private function ownLine(int $lineId): CartLine
    {
        $line = app(CartRepositoryContract::class)
            ->findLineForCustomer($lineId, $this->customerId());

        abort_if($line === null, 404);

        return $line;
    }

    /** Sent to the header alone: this screen listens too, and has its new list already. */
    private function recountHeader(): void
    {
        $this->dispatch('cart-changed')->to(CartLink::class);
    }

    /** The shell's shared toast. chrome.js owns notify(); this just asks for it. */
    private function toast(string $message): void
    {
        $this->dispatch('cart-notify', message: $message);
    }
}
