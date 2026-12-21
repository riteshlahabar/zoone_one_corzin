<?php

declare(strict_types=1);

namespace App\Support\SellingUnits;

use App\Enums\BusinessType;
use App\Models\Item;
use App\Models\SellingUnit;
use App\Repositories\Contracts\SellingUnitRepositoryContract;
use Illuminate\Support\Collection;

/**
 * The units one item may have: those admin offers its business type, plus any
 * it already has, which stay valid after admin stops offering them. The form
 * and the import both choose from here, so a posted id is never trusted.
 *
 * $known is the item itself, on an approved one also with its waiting change.
 */
final class UnitChoices
{
    public function __construct(private readonly SellingUnitRepositoryContract $units) {}

    /**
     * @param  list<Item>  $known
     * @return array<int, string> id => "Kilogram (kg)"
     */
    public function options(BusinessType $type, array $known = []): array
    {
        $offered = $this->units->offeredTo($type);

        return $this->allowed($type, $known)->mapWithKeys(fn (SellingUnit $unit): array => [
            (int) $unit->id => "{$unit->name} ({$unit->short_name})"
                .($offered->contains('id', $unit->id) ? '' : ' — no longer offered'),
        ])->all();
    }

    /** @param  list<Item>  $known */
    public function find(BusinessType $type, mixed $id, array $known = []): ?SellingUnit
    {
        return is_scalar($id) && ctype_digit((string) $id)
            ? $this->allowed($type, $known)->firstWhere('id', (int) $id)
            : null;
    }

    /**
     * "500 g" from a file: by short name, then by name, then by a common spelling.
     *
     * @param  list<Item>  $known
     */
    public function read(BusinessType $type, string $text, array $known = []): ?UnitOfSale
    {
        if (($parts = UnitText::split($text)) === null) {
            return null;
        }

        $units = $this->allowed($type, $known);
        $by = fn (string $column, string $word): ?SellingUnit => $units
            ->first(fn (SellingUnit $unit): bool => UnitText::key((string) $unit->getAttribute($column)) === $word);
        $unit = $by('short_name', $parts['word'])
            ?? $by('name', $parts['word'])
            ?? $by('short_name', $meant = UnitText::meant($parts['word']))
            // Admin may have renamed "piece" to "pc": "5 pcs" still means Piece.
            ?? $by('name', $meant);

        return $unit === null ? null : UnitOfSale::of($parts['quantity'], $unit, $known);
    }

    /** @return list<string> */
    public function shortNames(BusinessType $type): array
    {
        return array_values($this->units->offeredTo($type)->pluck('short_name')->all());
    }

    /**
     * @param  list<Item>  $known
     * @return Collection<int, SellingUnit>
     */
    private function allowed(BusinessType $type, array $known): Collection
    {
        $offered = $this->units->offeredTo($type)->toBase();
        $theirs = array_unique(array_filter(array_map(fn (Item $item): int => (int) $item->selling_unit_id, $known)));
        $missing = array_values(array_filter($theirs, fn (int $id): bool => ! $offered->contains('id', $id)));

        return $missing === [] ? $offered : $offered->concat($this->units->findMany($missing));
    }
}
