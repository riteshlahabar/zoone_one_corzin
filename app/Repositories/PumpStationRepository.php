<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\BusinessType;
use App\Enums\PumpChargerType;
use App\Enums\PumpDetail;
use App\Enums\PumpFacilityStatus;
use App\Enums\PumpFacilityType;
use App\Enums\PumpFuelFamily;
use App\Enums\PumpFuelType;
use App\Models\Place;
use App\Pump\PumpListFilters;
use App\Pump\PumpOffer;
use App\Pump\PumpSpot;
use App\Repositories\Concerns\MatchesSearchWords;
use App\Repositories\Contracts\PumpStationRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Search\SearchQuery;
use App\Search\SearchText;
use App\Search\SearchWord;
use App\Serviceability\AroundPincode;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Which stores are public is the store directory's own query, and which places
 * is Place's listed(), so this list cannot disagree with the other screens.
 */
final class PumpStationRepository implements PumpStationRepositoryContract
{
    use MatchesSearchWords;

    private const PLACE_COLUMNS = ['id', 'name', 'category_id', 'subcategory_id', 'short_description', 'image_path', 'phone', 'whatsapp',
        'address_line', 'area', 'city', 'landmark', 'district', 'state', 'pincode', 'lat', 'lng', 'is_active'];

    public function __construct(private readonly SellerRepositoryContract $sellers) {}

    public function spots(PumpListFilters $filters, ?AroundPincode $around = null): Collection
    {
        $stores = $this->sellers->publiclyListedQuery(['business_type' => BusinessType::PetrolPump->value])->reorder()->setEagerLoads([]);
        $found = $this->read($stores, true, ['store_name', 'address_line_2', 'city', 'pincode'], $filters, $around);

        // "Verified" is an approved store; the admin's places are not verified by anyone.
        return $filters->verified ? $found
            : $found->concat($this->read($this->listedPlaces(), false, ['name', 'area', 'city', 'pincode'], $filters, $around));
    }

    public function places(array $ids): Collection
    {
        return $this->listedPlaces()->whereKey($ids)->select(self::PLACE_COLUMNS)
            ->with(['category:id,name,slug,is_active,parent_id,business_type', 'subcategory:id,name,parent_id,is_active', 'weeklyHours'])
            ->get()->toBase()->keyBy('id');
    }

    public function offers(bool $stores, array $ids): array
    {
        $column = $stores ? 'seller_id' : 'place_id';
        $rows = fn (PumpDetail $what): Collection => $this->active($what, $column)->whereIn($column, $ids)->get()->toBase()->groupBy($column);
        [$fuels, $chargers, $facilities] = array_map($rows, [PumpDetail::Fuel, PumpDetail::Charger, PumpDetail::Facility]);
        $offers = [];

        foreach ($ids as $id) {
            $offers[$id] = PumpOffer::of($fuels->get($id, []), $chargers->get($id, []), $facilities->get($id, []));
        }

        return $offers;
    }

    private function listedPlaces(): Builder
    {
        return Place::query()->listed()->whereHas('category', fn (Builder $c) => $c->ofBusinessType(BusinessType::PetrolPump));
    }

    /**
     * @param  array{0: string, 1: string, 2: string, 3: string}  $texts  the columns of the name, area, city and pincode
     * @return Collection<int, PumpSpot>
     */
    private function read(Builder $query, bool $stores, array $texts, PumpListFilters $filters, ?AroundPincode $around): Collection
    {
        [$name, $area] = $texts;
        $this->narrow($query, $stores ? 'seller_id' : 'place_id', $texts, $filters);
        $around?->narrow($query);

        return $query->select(['id', "{$name} as name", "{$area} as area", 'city', 'pincode', 'lat', 'lng'])->get()->toBase()
            ->map(function ($row) use ($stores, $around): ?PumpSpot {
                $km = $around?->distanceTo($row->lat, $row->lng);
                $area = trim((string) $row->area) ?: trim((string) $row->city);

                return $around !== null && ! $around->covers($row->pincode, $km) ? null
                    : new PumpSpot((int) $row->id, $stores, (string) $row->name, $area, $km);
            })->filter()->values();
    }

    /** @param  list<string>  $texts */
    private function narrow(Builder $query, string $column, array $texts, PumpListFilters $filters): void
    {
        foreach ($filters->fuels as $family) {
            $query->whereIn('id', $family === PumpFuelFamily::Ev
                ? $this->active(PumpDetail::Charger, $column)->where('is_available', true)->select($column)
                : $this->active(PumpDetail::Fuel, $column)->where('is_available', true)->whereIn('fuel', $family->fuels())->select($column));
        }

        foreach ($filters->facilities as $facility) {
            $query->whereIn('id', $this->active(PumpDetail::Facility, $column)
                ->where('status', PumpFacilityStatus::Available->value)->whereIn('facility', $facility->types())->select($column));
        }

        // PumpStation::isAllDay() in SQL.
        $query->when($filters->allDay, fn (Builder $q) => $q->whereHas('weeklyHours', fn (Builder $day) => $day->where('is_closed', false)
            ->where('opens_at', '<', '00:01:00')->where('closes_at', '>=', '23:59:00'), '=', 7));

        if (trim($filters->search) !== '') {
            $this->search($query, $column, $texts, $filters->search);
        }
    }

    /**
     * Every word, in the pump's name, area, city, pincode or category, or in
     * the name of a fuel, charger or facility it has.
     *
     * @param  list<string>  $texts
     */
    private function search(Builder $query, string $column, array $texts, string $typed): void
    {
        $words = SearchQuery::fromText($typed)->words;

        if ($words === []) {
            $this->whereEveryWord($query, $typed, $texts);

            return;
        }

        foreach ($words as $word) {
            $query->where(function (Builder $any) use ($word, $texts, $column): void {
                foreach ($texts as $text) {
                    $this->orWhereWord($any, $text, $word);
                }

                $any->orWhereHas('category', fn (Builder $c) => $c->where(fn (Builder $name) => $this->orWhereWord($name, 'categories.name', $word)));
                $this->orWhereOffers($any, PumpDetail::Fuel, $column, 'fuel', $this->named(PumpFuelType::cases(), $word));
                $this->orWhereOffers($any, PumpDetail::Charger, $column, 'type', $this->named(PumpChargerType::cases(), $word, PumpFuelFamily::Ev->label()));
                $this->orWhereOffers($any, PumpDetail::Facility, $column, 'facility', $this->named(PumpFacilityType::cases(), $word));
            });
        }
    }

    /** @param  list<string>  $values */
    private function orWhereOffers(Builder $any, PumpDetail $what, string $column, string $field, array $values): void
    {
        if ($values !== []) {
            $any->orWhereIn('id', $this->active($what, $column)->whereIn($field, $values)->select($column));
        }
    }

    /**
     * Those whose label has the word, whose values are all the tables store.
     *
     * @param  list<BackedEnum>  $cases
     * @return list<string>
     */
    private function named(array $cases, SearchWord $word, string $also = ''): array
    {
        $found = array_filter($cases, fn (BackedEnum $case): bool => $word->strengthIn(SearchText::fold($case->label().' '.$also), false) !== null);

        return array_values(array_map(fn (BackedEnum $case): string => $case->value, $found));
    }

    private function active(PumpDetail $what, string $column): Builder
    {
        return $what->model()::query()->where('is_active', true)->whereNotNull($column);
    }
}
