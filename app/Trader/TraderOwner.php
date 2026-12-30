<?php

declare(strict_types=1);

namespace App\Trader;

use App\Models\TraderDetail;
use App\Models\TraderProduct;
use Illuminate\Database\Eloquent\Builder;

/**
 * Whose details or products: one store's, or those of one nearby place the
 * admin added. Every read and write of a trader's rows is scoped by it.
 */
final readonly class TraderOwner
{
    private function __construct(public ?int $sellerId, public ?int $placeId) {}

    public static function store(int $sellerId): self
    {
        return new self($sellerId, null);
    }

    public static function place(int $placeId): self
    {
        return new self(null, $placeId);
    }

    /** Whose this row is. */
    public static function of(TraderDetail|TraderProduct $row): self
    {
        return $row->seller_id === null ? self::place((int) $row->place_id) : self::store((int) $row->seller_id);
    }

    public function isStore(): bool
    {
        return $this->sellerId !== null;
    }

    /** "store-5" or "place-5": the two can share an id. */
    public function key(): string
    {
        return $this->isStore() ? 'store-'.$this->sellerId : 'place-'.$this->placeId;
    }

    /** @return array{seller_id: ?int, place_id: ?int} */
    public function columns(): array
    {
        return ['seller_id' => $this->sellerId, 'place_id' => $this->placeId];
    }

    public function scope(Builder $query): Builder
    {
        return $this->isStore() ? $query->where('seller_id', $this->sellerId) : $query->where('place_id', $this->placeId);
    }
}
