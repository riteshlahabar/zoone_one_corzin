<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Enums\FoodType;
use App\Models\Item;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * The item extra fields read the way callers need them. A variant has no
 * form of its own for HSN, the order cap or food type, so each falls back to
 * its product — the same rule the GST rate follows.
 *
 * @mixin Item
 */
trait HasItemExtras
{
    /** HSN/SAC printed on the invoice: this row's, else its product's. */
    public function hsnCode(): ?string
    {
        return $this->hsn_code ?? $this->parentRow()?->hsn_code;
    }

    /** The seller's own cap on how many go in one order, or null for none. */
    public function orderCap(): ?int
    {
        $cap = $this->max_per_order ?? $this->parentRow()?->max_per_order;

        return $cap === null ? null : (int) $cap;
    }

    public function foodType(): FoodType
    {
        $own = $this->food_type ?? FoodType::NotApplicable;

        return $own === FoodType::NotApplicable && $this->parentRow() !== null
            ? ($this->parentRow()->food_type ?? FoodType::NotApplicable)
            : $own;
    }

    /**
     * Selling price minus purchase price, in paise; null with no cost entered.
     * Seller panel only — `purchase_price_paise` is hidden from serialisation.
     */
    protected function marginPaise(): Attribute
    {
        return Attribute::get(fn (): ?int => $this->purchase_price_paise === null
            ? null
            : (int) $this->price_paise - (int) $this->purchase_price_paise);
    }

    /** Whether the seller is selling below what the item cost them. */
    public function sellsBelowCost(): bool
    {
        return $this->purchase_price_paise !== null
            && (int) $this->purchase_price_paise > (int) $this->price_paise;
    }

    /**
     * A shopper's search term against the name and the tags. The term is a
     * bound parameter with its LIKE wildcards escaped — never interpolated.
     */
    #[Scope]
    protected function matchingSearch(Builder $query, string $term): void
    {
        $term = trim($term);

        if ($term === '') {
            return;
        }

        $like = '%'.addcslashes(mb_strtolower($term), '%_\\').'%';

        $query->where(fn (Builder $q) => $q->where('name', 'like', $like)->orWhere('tags', 'like', $like));
    }

    private function parentRow(): ?Item
    {
        return $this->parent_item_id === null ? null : $this->parent;
    }
}
