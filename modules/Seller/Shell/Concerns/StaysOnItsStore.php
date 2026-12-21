<?php

declare(strict_types=1);

namespace Modules\Seller\Shell\Concerns;

use Livewire\Attributes\Locked;
use Modules\Seller\Shell\CurrentStore;

/**
 * For a screen that writes to the open store. The open store lives in the
 * session, so all tabs of a browser share it: a form opened for one store
 * would save into another after the seller switches stores in a second tab.
 *
 * The screen remembers the store it was opened for. While another one is open
 * no action of it runs, nothing is drawn again (what was typed stays), and
 * zooneone-crud.js shows why. Switching back makes the same form work again.
 */
trait StaysOnItsStore
{
    #[Locked]
    public ?int $openedStoreId = null;

    public function mountStaysOnItsStore(): void
    {
        $this->openedStoreId = $this->openStoreId();
    }

    /** Also for a request without an action, like a changed box: it would draw the other store's screen. */
    public function hydrateStaysOnItsStore(): void
    {
        if ($this->storeWasSwitched()) {
            $this->skipRender();
        }
    }

    /** @param  callable(mixed=): void  $returnEarly  called: Livewire leaves the action out */
    public function callStaysOnItsStore(string $methodName, array $params, callable $returnEarly): void
    {
        if (! $this->storeWasSwitched()) {
            return;
        }

        $returnEarly();
        $this->dispatch('seller-store-switched', message: $this->switchedMessage());
    }

    /** A page opened before this check existed has no id and is let through. */
    private function storeWasSwitched(): bool
    {
        return $this->openedStoreId !== null && $this->openedStoreId !== $this->openStoreId();
    }

    private function openStoreId(): ?int
    {
        $id = app(CurrentStore::class)->get()?->id;

        return $id === null ? null : (int) $id;
    }

    private function switchedMessage(): string
    {
        $current = app(CurrentStore::class);
        $mine = $current->stores()?->whereKey($this->openedStoreId)->value('store_name');
        $open = $current->get()?->store_name;

        if ($mine === null || $open === null) {
            return 'Nothing was saved: this page is for a store you can no longer open. Please reload the page.';
        }

        return "Nothing was saved. This page is for \"{$mine}\", but \"{$open}\" is now the open store. "
            ."Open \"{$mine}\" again in Store Management and press the button once more, or reload this page to work on \"{$open}\".";
    }
}
