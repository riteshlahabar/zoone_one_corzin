<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\ItemDailyView;
use App\Models\Order;
use App\Repositories\Concerns\ListsPublicItems;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Repositories\Contracts\PopularItemRepositoryContract;
use App\Repositories\Contracts\ServingStoreRepositoryContract;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;

/**
 * Only the order of the ids is cached. Which of them a visitor may see and buy
 * is asked of the database on every call.
 */
final class PopularItemRepository implements PopularItemRepositoryContract
{
    use ListsPublicItems;

    private const CACHE_KEY = 'popular_items.ranking';

    private const CACHE_SECONDS = 600;

    /** The longest sold list and viewed list kept; a pincode picks from these. */
    private const MAX_RANKED = 1000;

    public function __construct(
        private readonly ServingStoreRepositoryContract $servingStores,
        private readonly ItemRepositoryContract $items,
    ) {}

    public function popularPubliclyListed(int $limit, ?string $servesPincode = null): Collection
    {
        $popular = $this->ranked($limit, $servesPincode);

        if ($popular->count() >= $limit) {
            return $popular;
        }

        // merge() keeps one row per id, in its first place.
        return $popular->merge($this->items->latestPubliclyListed($limit, $servesPincode))->take($limit)->values();
    }

    /** The best ranked items this visitor can buy, best first. */
    private function ranked(int $limit, ?string $servesPincode): Collection
    {
        $ranking = Cache::remember(self::CACHE_KEY, self::CACHE_SECONDS, fn (): array => $this->ranking());

        if ($ranking === []) {
            return new Collection;
        }

        $products = $this->publicProducts($servesPincode);
        $onSale = (clone $products)->whereIn('id', $ranking)->pluck('id')->all();
        $top = array_slice(array_values(array_intersect($ranking, $onSale)), 0, $limit);

        if ($top === []) {
            return new Collection;
        }

        $place = array_flip($top);

        return $products->whereIn('id', $top)->get()->sortBy(fn ($item): int => $place[$item->id])->values();
    }

    /** @return list<int> listing ids: most sold first, then most viewed */
    private function ranking(): array
    {
        $from = IstDate::today()->subDays(self::WINDOW_DAYS - 1);

        return array_values(array_unique([...$this->mostSold($from), ...$this->mostViewed($from)]));
    }

    /**
     * Units of delivered orders less refunded units, the reports' own meaning
     * of a sale (Order::earned() and NetOfRefunds). An order line names the
     * option bought, so an option's units go to the product it belongs to.
     *
     * @return list<int>
     */
    private function mostSold(CarbonImmutable $from): array
    {
        $lines = Order::query()->earned($from)
            ->join('order_lines', 'order_lines.order_id', '=', 'orders.id')
            ->join('items', 'items.id', '=', 'order_lines.item_id')
            ->groupBy('order_lines.item_id', 'items.parent_item_id')
            ->toBase()
            ->select(['order_lines.item_id', 'items.parent_item_id'])
            // A constant of ours, no value in it.
            ->selectRaw('SUM('.NetOfRefunds::LINE_UNITS.') as units')
            ->get();

        $units = [];

        foreach ($lines as $line) {
            $listing = (int) ($line->parent_item_id ?? $line->item_id);
            $units[$listing] = ($units[$listing] ?? 0) + (int) $line->units;
        }

        // arsort() is stable, so among equals the newest stays first.
        $units = array_filter($units, fn (int $sold): bool => $sold > 0);
        krsort($units);
        arsort($units);

        return array_slice(array_keys($units), 0, self::MAX_RANKED);
    }

    /** @return list<int> */
    private function mostViewed(CarbonImmutable $from): array
    {
        try {
            return ItemDailyView::query()
                ->where('viewed_on', '>=', $from->toDateString())
                ->groupBy('item_id')
                ->select('item_id')
                ->selectRaw('SUM(views) as total_views')
                ->orderByDesc('total_views')
                ->orderByDesc('item_id')
                ->limit(self::MAX_RANKED)
                ->toBase()
                ->get()
                ->map(fn ($row): int => (int) $row->item_id)
                ->all();
        } catch (QueryException $e) {
            // Not migrated yet: the strip still has its sold and newest items.
            report($e);

            return [];
        }
    }
}
