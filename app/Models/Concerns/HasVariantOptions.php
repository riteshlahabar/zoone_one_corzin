<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Enums\ItemKind;
use App\Enums\ItemStatus;
use App\Enums\ProductType;
use App\Models\Item;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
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

    /**
     * Whether a customer can buy this listing now: the PHP twin of the
     * sellable() scope, for a list that already loaded its variants. A
     * service answers for itself: its packages are not stock.
     */
    public function isOnSale(): bool
    {
        return $this->stockRows()->contains(fn (Item $row) => $row->isSellable());
    }

    /** Why a customer cannot buy any option of this listing, or null when they can. */
    public function offSaleReason(): ?string
    {
        return match (true) {
            $this->isOnSale() => null,
            $this->is_stock_blocked, ! $this->status->canSell(), $this->isPaused() => $this->unavailableReason(),
            default => 'Out of stock',
        };
    }

    /** The seller's own switch: on while any option is marked in stock, whatever its count. */
    public function isMarkedInStock(): bool
    {
        return $this->stockRows()->contains(fn (Item $row) => (bool) $row->is_in_stock);
    }

    /** What every option has left, added up; null when none of them is counted. */
    protected function stockTotal(): Attribute
    {
        return Attribute::get(function (): ?int {
            $counted = $this->stockRows()->whereNotNull('stock_qty');

            return $counted->isEmpty() ? null : (int) $counted->sum('stock_qty');
        });
    }

    /** At least one option is marked in stock, not withdrawn and not sold out. */
    protected function hasStock(): Attribute
    {
        return Attribute::get(fn (): bool => $this->stockRows()->contains(
            fn (Item $row) => $row->is_in_stock && ! $row->is_stock_blocked && ! $row->isSoldOut(),
        ));
    }

    /**
     * The rows that carry this listing's stock.
     *
     * @return Collection<int, Item>
     */
    private function stockRows(): Collection
    {
        return $this->kind === ItemKind::Service ? collect([$this]) : $this->options();
    }

    /**
     * What customers are offered: sellable(), and a service only while its own
     * "Taking bookings" switch is on, whatever its packages say.
     */
    #[Scope]
    protected function offered(Builder $query): void
    {
        $query->sellable()->where(fn (Builder $any) => $any
            ->where('kind', '!=', ItemKind::Service->value)
            ->orWhere('is_in_stock', true));
    }

    /** On its page and not paused by its shop: what sellable() asks besides stock. */
    #[Scope]
    protected function listed(Builder $query): void
    {
        $query->onItemPage()->where('is_paused', false);
    }

    /**
     * Published, not withdrawn and a row of its own: what a product page opens.
     * A paused row still opens there, only to say it is not available.
     */
    #[Scope]
    protected function onItemPage(Builder $query): void
    {
        $query->where('status', ItemStatus::Published->value)->where('is_stock_blocked', false)->standalone();
    }

    /** The has_stock attribute as a WHERE, so a filter agrees with the column. */
    #[Scope]
    protected function withStockLeft(Builder $query): void
    {
        $query->where(fn (Builder $any) => $any
            ->where(fn (Builder $own) => $this->hasStockLeft($own->where('is_stock_blocked', false)))
            ->orWhere(fn (Builder $product) => $product
                ->where('kind', ItemKind::Product->value)
                ->whereHas('variants', fn (Builder $variant) => $this->hasStockLeft($variant->where('is_stock_blocked', false)))));
    }

    /** Sorts by the stock_total or has_stock attribute. */
    #[Scope]
    protected function orderByStock(Builder $query, string $attribute, string $direction): void
    {
        $options = Item::query()->from('items as stock_rows')
            ->where(fn (Builder $q) => $q->whereColumn('stock_rows.parent_item_id', 'items.id')
                ->orWhere(fn (Builder $own) => $own->whereColumn('stock_rows.id', 'items.id')
                    ->where('stock_rows.product_type', '!=', ProductType::Variable->value)));

        $attribute === 'stock_total'
            ? $options->selectRaw('sum(stock_rows.stock_qty)')
            : $this->hasStockLeft($options)->selectRaw('count(*) > 0');

        $query->orderBy($options, $direction === 'desc' ? 'desc' : 'asc');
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
