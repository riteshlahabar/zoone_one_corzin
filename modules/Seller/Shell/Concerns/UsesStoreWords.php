<?php

declare(strict_types=1);

namespace Modules\Seller\Shell\Concerns;

use Modules\Seller\Shell\StoreWords;

/** The open store's words, for a screen that has a store(). */
trait UsesStoreWords
{
    /** Per request only: Livewire never serialises a private property. */
    private ?StoreWords $storeWords = null;

    protected function words(): StoreWords
    {
        return $this->storeWords ??= StoreWords::for($this->store());
    }
}
