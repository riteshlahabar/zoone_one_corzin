<?php

declare(strict_types=1);

namespace App\Repositories\Concerns;

use App\Enums\TradeUnit;
use App\Models\TraderDetail;
use App\Models\TraderProduct;
use App\Trader\TraderFilters;
use Closure;
use Illuminate\Database\Eloquent\Builder;

/**
 * The filters of the traders list, for the stores and for the places alike.
 * `$owner` is the column of the trader tables that points at the row listed.
 */
trait NarrowsTraders
{
    use MatchesSearchWords;

    /** @param  list<string>  $columns  the row's own columns the search box looks in */
    private function narrow(Builder $query, TraderFilters $filters, string $owner, array $columns): Builder
    {
        $id = $query->qualifyColumn('id');
        $search = $this->withoutTradeWords($filters->search);

        if ($search !== '') {
            $this->whereEveryWord($query, $search, $columns, fn (Builder $any, Closure $match) => $any
                ->orWhereIn($id, $this->detailsOf($owner)->where(fn (Builder $q) => $match($match($q, 'market_name'), 'supplier_type')))
                ->orWhereIn($id, $this->detailsOf($owner)->whereHas('dealsIn', fn (Builder $c) => $c->active()->where(fn (Builder $q) => $match($q, 'categories.name'))))
                ->orWhereIn($id, TraderProduct::query()->select($owner)->whereNotNull($owner)->where('is_active', true)
                    ->where(fn (Builder $q) => $match($q, 'name'))));
        }

        if ($filters->categoryId !== null) {
            $query->whereIn($id, $this->detailsOf($owner)->whereHas('dealsIn', fn (Builder $c) => $c->whereKey($filters->categoryId)));
        }

        if ($filters->markets === [] && $filters->types === [] && $filters->orderBand === null) {
            return $query;
        }

        $details = $this->detailsOf($owner)
            ->when($filters->types !== [], fn (Builder $q) => $q->whereIn('supplier_type', $filters->types))
            ->when($filters->orderBand !== null, fn (Builder $q) => $q->where(fn (Builder $any) => $this->withinBand($any, ...$filters->orderBand->kilograms())));

        foreach ($filters->markets as $oneOf) {
            $details->whereIn('market_name', $oneOf);
        }

        return $query->whereIn($id, $details);
    }

    private function detailsOf(string $owner): Builder
    {
        return TraderDetail::query()->select($owner)->whereNotNull($owner);
    }

    /** A minimum order is stored in its own unit, so each unit is asked in its own numbers. */
    private function withinBand(Builder $any, int $from, ?int $to): void
    {
        foreach (TradeUnit::cases() as $unit) {
            $any->orWhere(fn (Builder $q) => $q->where('min_order_unit', $unit->value)
                ->where('min_order_quantity', '>=', $from / $unit->kilograms())
                ->when($to !== null, fn (Builder $end) => $end->where('min_order_quantity', '<=', $to / $unit->kilograms())));
        }
    }

    /** Everybody here is a trader and a supplier: "onion supplier" looks for onion. */
    private function withoutTradeWords(string $text): string
    {
        return trim((string) preg_replace('/\b(?:suppliers?|traders?|dealers?)\b/iu', ' ', $text));
    }
}
