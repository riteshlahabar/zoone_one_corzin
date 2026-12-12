<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Item;
use App\Support\Money;
use Illuminate\Support\Collection;

/**
 * A product and its variants seen as the options a customer chooses from:
 * the product row first, then each variant, cheapest first.
 *
 * @mixin Item
 */
trait HasVariantOptions
{
    /** @return Collection<int, Item> */
    public function options(): Collection
    {
        $variants = $this->variants->each(fn (Item $variant) => $variant->setRelation('parent', $this));

        // A Variable product is not an option itself: only its variations sell.
        if ($this->isVariable()) {
            return $variants->values();
        }

        return collect([$this])->merge($variants)->values();
    }

    /** @return Collection<int, Item> */
    public function sellableOptions(): Collection
    {
        return $this->options()->filter(fn (Item $option) => $option->isSellable())->values();
    }

    public function hasVariants(): bool
    {
        return $this->variants->isNotEmpty();
    }

    /** The cheapest option a customer can buy now — the "From ₹X" on a card. */
    public function listingPrice(): Money
    {
        $cheapest = $this->sellableOptions()->min('price_paise');

        return Money::fromPaise((int) ($cheapest ?? $this->price_paise));
    }

    /** "From ₹39.50" when there is a choice, the plain price otherwise. */
    public function listingPriceLabel(): string
    {
        return ($this->hasVariants() ? 'From ' : '').$this->listingPrice()->format();
    }
}
