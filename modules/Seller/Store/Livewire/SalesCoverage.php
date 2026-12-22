<?php

declare(strict_types=1);

namespace Modules\Seller\Store\Livewire;

use App\Actions\Seller\Data\SalesCoverageData;
use App\Actions\Seller\SaveSalesCoverageAction;
use App\Enums\CoverageLevel;
use App\Exceptions\CoverageRejectedException;
use App\Models\PincodeCentroid;
use App\Models\Seller;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Repositories\Contracts\SellerCoverageRepositoryContract;
use App\Support\IndianStates;
use App\Support\Pincode;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Seller\Shell\Concerns\StaysOnItsStore;
use Modules\Seller\Shell\Concerns\UsesStoreWords;
use Modules\Seller\Shell\CurrentStore;
use Modules\Seller\Store\Livewire\Concerns\AddsNewPincodes;

/**
 * "Delivery Areas" ("Service Areas" for a service store): where the signed-in
 * store sells — all India, states,
 * cities, single pincodes, in any mix. The shop's own pincode is always on.
 *
 * Nothing posted names a store: the store is CurrentStore, re-read on every
 * call, so one seller cannot read or write another's coverage (no IDOR).
 * All 36 states are offered; cities come from the pincode master.
 * SaveSalesCoverageAction re-checks each one before saving. A single pincode
 * may be new to the master: see AddsNewPincodes.
 */
#[Layout('cuba.layouts.master')]
final class SalesCoverage extends Component
{
    use AddsNewPincodes, StaysOnItsStore, UsesStoreWords;

    private const FIELD_ORDER = ['states', 'cities', 'pincodes'];

    public bool $allIndia = false;

    /** @var list<string> */
    public array $states = [];

    /** @var list<string> "State|City" keys */
    public array $cities = [];

    /** @var list<string> */
    public array $pincodes = [];

    public string $cityTerm = '';

    public string $pincodeTerm = '';

    public function mount(): void
    {
        $store = $this->store();
        $this->allIndia = (bool) $store->covers_all_india;

        foreach (app(SellerCoverageRepositoryContract::class)->forSeller((int) $store->id) as $row) {
            match ($row->level) {
                CoverageLevel::State => $this->states[] = $row->state,
                CoverageLevel::City => $this->cities[] = $row->state.'|'.$row->city,
                CoverageLevel::Pincode => $this->pincodes[] = (string) $row->pincode,
            };
        }
    }

    public function addCity(string $key): void
    {
        [$state, $city] = array_pad(explode('|', $key, 2), 2, '');

        if (! app(PincodeRepositoryContract::class)->cityExists($state, $city)) {
            $this->fail('cities', 'Choose a city from the suggestions.');

            return;
        }

        $this->cities = array_values(array_unique([...$this->cities, $state.'|'.$city]));
        $this->cityTerm = '';
        $this->resetErrorBag('cities');
    }

    public function removeCity(string $key): void
    {
        $this->cities = array_values(array_diff($this->cities, [$key]));
    }

    public function addPincode(string $pincode): void
    {
        $pincode = Pincode::normalise($pincode);

        if (! Pincode::isValid($pincode)) {
            $this->fail('pincodes', Pincode::MESSAGE);

            return;
        }

        if (! isset($this->newPlaces[$pincode]) && app(PincodeRepositoryContract::class)->centroid($pincode) === null) {
            $this->fail('pincodes', CoverageRejectedException::unknownPincode($pincode)->getMessage());

            return;
        }

        $this->choosePincode($pincode);
    }

    public function removePincode(string $pincode): void
    {
        $this->pincodes = array_values(array_diff($this->pincodes, [$pincode]));
    }

    public function save(): mixed
    {
        $this->validateAndFocus();

        try {
            app(SaveSalesCoverageAction::class)->handle($this->store(), SalesCoverageData::fromInput(
                $this->allIndia, $this->states, $this->cities, $this->pincodes, $this->newPlaces,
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
        $pincodes = app(PincodeRepositoryContract::class);
        $store = $this->store();
        $words = $this->words();
        $cityTerm = trim($this->cityTerm);
        $citySuggestions = mb_strlen($cityTerm) >= 2 ? $pincodes->suggestCities($cityTerm) : [];

        return view('seller-store::coverage', [
            'newPincode' => $this->pincodeToPlace(),
            'title' => $words->areas,
            'allStates' => IndianStates::options(),
            'shopPincode' => (string) $store->pincode,
            'citySuggestions' => $citySuggestions,
            'unknownCity' => mb_strlen($cityTerm) >= 2 && $citySuggestions === [] ? $cityTerm : null,
            'pincodeSuggestions' => mb_strlen(trim($this->pincodeTerm)) >= 3
                ? $pincodes->suggest($this->pincodeTerm)->map(fn (PincodeCentroid $r): array => [
                    'pincode' => (string) $r->pincode, 'label' => $r->label(),
                ])->all()
                : [],
        ])->layoutData([
            'pageTitle' => $words->areas,
            'breadcrumbs' => [['label' => 'My store'], ['label' => $words->areas]],
        ]);
    }

    private function choosePincode(string $pincode): void
    {
        $this->pincodes = array_values(array_unique([...$this->pincodes, $pincode]));
        $this->pincodeTerm = '';
        $this->resetErrorBag('pincodes');
    }

    private function validateAndFocus(): void
    {
        $this->validateNamingFirstInvalid([
            'allIndia' => ['boolean'],
            'states' => ['array', 'max:36'],
            'states.*' => ['string', Rule::in(IndianStates::ALL)],
            'cities' => ['array', 'max:300'],
            'cities.*' => ['string', 'max:170'],
            'pincodes' => ['array', 'max:500'],
            'pincodes.*' => ['string', Pincode::RULE],
        ], [
            'states.max' => 'Choose at most 36 states — or pick All India.',
            'states.*.in' => 'Choose states from the list only.',
            'cities.max' => 'Choose at most 300 cities — or pick their states instead.',
            'cities.*.max' => 'Choose cities from the suggestions only.',
            'pincodes.max' => 'Choose at most 500 pincodes — or pick their cities instead.',
            'pincodes.*.regex' => 'Enter a valid 6-digit pincode.',
        ], self::FIELD_ORDER);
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
