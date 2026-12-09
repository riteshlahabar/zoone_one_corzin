<?php

declare(strict_types=1);

namespace Modules\Customer\Catalog\Livewire\Concerns;

use App\Models\Item;

/**
 * The size / pack picker on a product page. Only an id crosses the wire, and
 * it is honoured only when it is the product itself or one of its own
 * variants that can be sold right now — anything else falls back to the
 * first option a customer can actually buy.
 */
trait ChoosesOption
{
    public ?int $optionId = null;

    public function chooseOption(int $id): void
    {
        $this->optionId = $id;
        $this->quantity = 1;
        $this->resetValidation('quantity');
        $this->notice = '';
    }

    private function selectedOption(Item $product): Item
    {
        $options = $product->sellableOptions();

        $chosen = $this->optionId === null ? null : $options->firstWhere('id', $this->optionId);

        return $chosen ?? $options->first() ?? $product;
    }
}
