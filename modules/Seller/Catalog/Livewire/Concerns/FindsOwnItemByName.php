<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Models\Item;
use App\Repositories\Contracts\ItemRepositoryContract;
use RuntimeException;

/** How a row of a seller's file finds the product or service it is about: by name, inside the signed-in store. */
trait FindsOwnItemByName
{
    private function ownItemNamed(int $sellerId, string $name): ?Item
    {
        $found = app(ItemRepositoryContract::class)->namedInStore($sellerId, $name);

        // Guessing could change the wrong one.
        if ($found->count() > 1) {
            throw new RuntimeException("You have {$found->count()} entries named \"{$name}\", so the file cannot tell which one you mean. Change it on its edit screen.");
        }

        return $found->first();
    }
}
