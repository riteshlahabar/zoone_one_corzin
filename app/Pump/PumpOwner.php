<?php

declare(strict_types=1);

namespace App\Pump;

use App\Models\Place;
use App\Models\Seller;
use Illuminate\Database\Eloquent\Builder;

/**
 * Whose pump a fuel price, EV charger or facility belongs to: a seller's
 * store, or a place the admin added. Every read and write goes through one,
 * so a row of another pump is never reached.
 */
final readonly class PumpOwner
{
    private function __construct(
        public string $column,
        public int $id,
    ) {}

    public static function store(Seller|int $store): self
    {
        return new self('seller_id', $store instanceof Seller ? (int) $store->id : $store);
    }

    public static function place(Place|int $place): self
    {
        return new self('place_id', $place instanceof Place ? (int) $place->id : $place);
    }

    public function own(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn($this->column), $this->id);
    }

    /** @return array{seller_id: ?int, place_id: ?int} for a new row */
    public function attributes(): array
    {
        return ['seller_id' => null, 'place_id' => null, $this->column => $this->id];
    }
}
