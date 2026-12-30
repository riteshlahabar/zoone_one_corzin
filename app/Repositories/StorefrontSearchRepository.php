<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\BusinessType;
use App\Enums\ItemKind;
use App\Models\Category;
use App\Models\Place;
use App\Repositories\Concerns\FindsSearchCandidates;
use App\Repositories\Concerns\ListsPublicItems;
use App\Repositories\Contracts\NearbyPlaceRepositoryContract;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Repositories\Contracts\ServiceRepositoryContract;
use App\Repositories\Contracts\ServingStoreRepositoryContract;
use App\Repositories\Contracts\StorefrontSearchRepositoryContract;
use App\Search\SearchCandidate;
use App\Search\SearchCategories;
use App\Search\SearchPage;
use App\Search\SearchQuery;
use App\Search\SearchRanker;
use App\Serviceability\AroundPincode;
use App\Support\Pincode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;

/**
 * Two steps per group: fetch the candidates with a few columns, rank them in
 * PHP, then load the cards of the page asked for.
 */
final class StorefrontSearchRepository implements StorefrontSearchRepositoryContract
{
    use FindsSearchCandidates;
    use ListsPublicItems;

    /** Read once for all the groups of a page. */
    private ?SearchCategories $categories = null;

    /** @var array<string, AroundPincode> */
    private array $around = [];

    /** @var array<string, list<int>> */
    private array $serving = [];

    public function __construct(
        private readonly ServingStoreRepositoryContract $servingStores,
        private readonly ServiceRepositoryContract $services,
        private readonly SellerRepositoryContract $sellers,
        private readonly PincodeRepositoryContract $pincodes,
    ) {}

    public function search(string $group, SearchQuery $query, ?string $pincode, int $perPage, int $page): SearchPage
    {
        $all = $query->listsWhole($group);

        if ($query->words === [] && ! $all) {
            return new SearchPage($this->paginated(new Collection, 0, $perPage, $page));
        }

        $pincode = Pincode::isValid((string) $pincode) ? $pincode : null;
        $ranked = SearchRanker::rank($query, $this->candidatesOf($group, $query, $all, $pincode), $all, BusinessType::tryFrom($group) !== null);
        $hits = collect($ranked['hits'])->forPage($page, $perPage);
        $ids = $hits->pluck('id')->all();
        $cards = $ids === [] ? new Collection : $this->cards($group)->whereKey($ids)->get()->keyBy('id');

        return new SearchPage(
            // A row withdrawn between the two queries is left out.
            $this->paginated(collect($ids)->map(fn (int $id) => $cards->get($id))->filter()->values(), count($ranked['hits']), $perPage, $page),
            $hits->whereNotNull('distanceKm')->pluck('distanceKm', 'id')->all(),
            $group === self::STORES ? $hits->reject(fn (SearchCandidate $hit): bool => $hit->reaches)->pluck('id')->values()->all() : [],
            $ranked['partial'],
        );
    }

    public function atPincode(string $group, string $pincode, int $perPage, int $page): SearchPage
    {
        $rows = match ($group) {
            self::PLACES => $this->cards($group)->where('pincode', $pincode)->orderBy('name'),
            self::STORES => $this->cards($group)->whereIn('sellers.id', $this->servingIds($pincode)),
            default => $this->cards($group)->whereIn('items.seller_id', $this->servingIds($pincode))->orderBy('items.name'),
        };

        return new SearchPage($rows->orderBy($rows->qualifyColumn('id'))->paginate($perPage, page: $page));
    }

    /** @return Collection<int, SearchCandidate> */
    private function candidatesOf(string $group, SearchQuery $query, bool $all, ?string $pincode): Collection
    {
        $around = $pincode === null ? null : $this->around[$pincode] ??= new AroundPincode(
            $pincode, $this->pincodes->located($pincode), (float) max(NearbyPlaceRepositoryContract::RADII_KM),
        );
        $serving = $pincode === null ? null : $this->servingIds($pincode);
        $categories = $this->categories ??= SearchCategories::of(Category::query()->get(['id', 'name', 'parent_id']));

        return match ($group) {
            self::PLACES => $this->placeCandidates($query, $all, $categories, $around),
            self::STORES => $this->storeCandidates($this->sellers->publiclyListedQuery(), $query, $all, $categories, $around, $serving),
            default => $this->itemCandidates(
                $this->publicItemsOf(BusinessType::from($group))->setEagerLoads([])
                    ->when($serving !== null, fn (Builder $q) => $q->whereIn('items.seller_id', $serving)),
                $query, $all, $categories, $around,
            ),
        };
    }

    /** The rows customers may see, with what their cards read. */
    private function cards(string $group): Builder
    {
        return match ($group) {
            self::PLACES => Place::query()->listed()->with(['category:id,name,slug,is_active,parent_id,business_type', 'subcategory:id,name,parent_id,is_active', 'weeklyHours']),
            self::STORES => $this->sellers->publiclyListedQuery(),
            default => $this->publicItemsOf(BusinessType::from($group))->with(['seller:id,store_name', 'category:id,name', 'variants']),
        };
    }

    /** The rows the matching detail page would open. Food is told from products by its category's business type. */
    private function publicItemsOf(BusinessType $type): Builder
    {
        $food = fn (Builder $category) => $category->ofBusinessType(BusinessType::Food);

        return match ($type) {
            BusinessType::Service => $this->services->publicServicesQuery(),
            BusinessType::Food => $this->publiclyListed()->where('items.kind', ItemKind::Product->value)->whereHas('category', $food),
            BusinessType::Product => $this->publiclyListed()->where('items.kind', ItemKind::Product->value)->whereDoesntHave('category', $food),
            // Their listings are not items; such a store is found among the stores.
            BusinessType::Lodging, BusinessType::PetrolPump, BusinessType::MarketYard => $this->publiclyListed()->whereKey([]),
        };
    }

    /** @return list<int> */
    private function servingIds(string $pincode): array
    {
        return $this->serving[$pincode] ??= $this->servingStores->idsServingPincode($pincode);
    }

    private function paginated(Collection $rows, int $total, int $perPage, int $page): LengthAwarePaginator
    {
        return new LengthAwarePaginator($rows, $total, $perPage, $page, ['path' => Paginator::resolveCurrentPath()]);
    }
}
