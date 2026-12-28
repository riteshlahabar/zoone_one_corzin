<?php

declare(strict_types=1);

namespace Modules\Seller\Store\Livewire;

use App\Actions\Seller\Data\SalesCoverageData;
use App\Actions\Seller\SaveSalesCoverageAction;
use App\Enums\CoverageLevel;
use App\Exceptions\CoverageRejectedException;
use App\Models\Seller;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Repositories\Contracts\SellerCoverageRepositoryContract;
use App\Support\IndianStates;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Seller\Shell\Concerns\StaysOnItsStore;
use Modules\Seller\Shell\Concerns\UsesStoreWords;
use Modules\Seller\Shell\CurrentStore;
use Modules\Seller\Store\Livewire\Concerns\AddsNewPincodes;
use Modules\Seller\Store\Livewire\Concerns\CascadesAreaPicks;
use Modules\Seller\Store\Livewire\Concerns\DescribesAreaDropdowns;

/**
 * "Delivery Areas" ("Service Areas" for a service store, "Booking Areas" for a lodging store): where the signed-in
 * store sells. All India, or State → City → Pincode dropdowns with ticks
 * (CascadesAreaPicks), plus single pincodes new to the list (AddsNewPincodes).
 * The shop's own pincode is always on. A pickup-only store has no areas, so
 * it is sent to its profile, where home delivery is turned on.
 *
 * Nothing posted names a store: the store is CurrentStore, re-read on every
 * call, so one seller cannot read or write another's areas (no IDOR).
 * SaveSalesCoverageAction re-checks every pick against the pincode list.
 */
#[Layout('cuba.layouts.master')]
final class SalesCoverage extends Component
{
    use AddsNewPincodes, CascadesAreaPicks, DescribesAreaDropdowns, StaysOnItsStore, UsesStoreWords;

    private const FIELD_ORDER = ['states', 'cities', 'pincodes', 'pincodeTerm'];

    public bool $allIndia = false;

    public function mount(): void
    {
        $store = $this->store();

        if ($store->isPickupOnly()) {
            $this->leaveToProfile();

            return;
        }

        $this->allIndia = (bool) $store->covers_all_india;
        $rows = app(SellerCoverageRepositoryContract::class)->forSeller((int) $store->id);

        $this->loadPicks($rows, app(PincodeRepositoryContract::class)->placesOf(
            $rows->where('level', CoverageLevel::Pincode)->pluck('pincode')->map(fn ($pincode): string => (string) $pincode)->values()->all(),
        ));
    }

    public function save(): mixed
    {
        // Turned to pickup only in another tab since this page was opened.
        if ($this->store()->isPickupOnly()) {
            return $this->leaveToProfile();
        }

        if (! $this->allIndia) {
            $this->validateAndFocus();
        }

        try {
            app(SaveSalesCoverageAction::class)->handle($this->store(), SalesCoverageData::fromInput(
                $this->allIndia,
                $this->allCities,
                $this->allPincodes,
                [...array_map(fn (string $key): string => Str::afterLast($key, '|'), $this->pincodes), ...array_map('strval', array_keys($this->newPlaces))],
                $this->newPlaces,
            ));
        } catch (CoverageRejectedException $e) {
            $this->fail($e->field, $e->getMessage());

            return null;
        }

        session()->flash('success', $this->words()->areas.' saved.');

        return $this->redirectRoute('seller.store.coverage', navigate: false);
    }

    public function render(): View
    {
        $store = $this->store();
        $words = $this->words();
        $known = $this->typedPincodeRow();

        return view('seller-store::coverage', [
            'title' => $words->areas,
            'dropdowns' => $this->areaDropdowns(),
            'shopPincode' => (string) $store->pincode,
            'newPincode' => $this->pincodeToPlace(),
            'knownPincode' => $known === null ? null : $this->knownPincodeMessage($known),
            'allStates' => IndianStates::options(),
        ])->layoutData([
            'pageTitle' => $words->areas,
            'breadcrumbs' => [['label' => 'My store'], ['label' => $words->areas]],
        ]);
    }

    private function leaveToProfile(): mixed
    {
        session()->flash('info', CoverageRejectedException::pickupOnly()->getMessage());

        return $this->redirectRoute('seller.store.profile', navigate: false);
    }

    private function validateAndFocus(): void
    {
        $this->validateNamingFirstInvalid([
            'states' => ['array', 'max:36'],
            'states.*' => ['string', Rule::in(IndianStates::ALL)],
            'cities' => ['array', 'max:300'],
            'cities.*' => ['string', 'max:170'],
            'pincodes' => ['array', 'max:500'],
            'pincodes.*' => ['string', 'max:180', 'regex:/\|[1-9][0-9]{5}$/'],
        ], [
            'states.max' => 'Choose at most 36 states, or turn on all India.',
            'states.*.in' => 'Choose states from the list only.',
            'cities.max' => 'Choose at most 300 cities, or tick All for their states.',
            'cities.*.max' => 'Choose cities from the list only.',
            'pincodes.max' => 'Choose at most 500 pincodes, or tick All for their cities.',
            'pincodes.*.max' => 'Choose pincodes from the list only.',
            'pincodes.*.regex' => 'Choose pincodes from the list only.',
        ], self::FIELD_ORDER);

        $this->requireAPickUnderEachTick();
    }

    /** A state not on All needs a ticked city, a city not on All a ticked pincode. */
    private function requireAPickUnderEachTick(): void
    {
        $parent = fn (string $key): string => Str::beforeLast($key, '|');
        $messages = array_filter([
            'cities' => array_map(
                fn (string $state): string => "Choose the cities of {$state}, or tick All.",
                array_values(array_diff($this->states, $this->allCities, array_map($parent, $this->cities))),
            ),
            'pincodes' => array_map(
                fn (string $city): string => 'Choose the pincodes of '.Str::after($city, '|').', or tick All.',
                array_values(array_diff($this->cities, $this->allPincodes, array_map($parent, $this->pincodes))),
            ),
        ]);

        if ($messages !== []) {
            $this->dispatch('crud-focus-invalid', field: array_key_first($messages));

            throw ValidationException::withMessages($messages);
        }
    }

    /**
     * Validate, and on failure scroll to the first invalid field of `$order`.
     *
     * @param  array<string, mixed>  $rules
     * @param  array<string, string>  $messages
     * @param  list<string>  $order
     */
    private function validateNamingFirstInvalid(array $rules, array $messages, array $order): void
    {
        try {
            $this->validate($rules, $messages);
        } catch (ValidationException $e) {
            $keys = collect($e->validator->errors()->keys());

            foreach ($order as $field) {
                if ($keys->contains(fn (string $key): bool => str_starts_with($key, $field))) {
                    $this->dispatch('crud-focus-invalid', field: $field);

                    break;
                }
            }

            throw $e;
        }
    }

    private function fail(string $field, string $message): void
    {
        $this->addError($field, $message);
        $this->dispatch('crud-focus-invalid', field: $field);
    }

    private function store(): Seller
    {
        return app(CurrentStore::class)->orFail();
    }
}
