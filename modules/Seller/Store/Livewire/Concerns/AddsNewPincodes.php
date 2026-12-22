<?php

declare(strict_types=1);

namespace Modules\Seller\Store\Livewire\Concerns;

use App\Models\PincodeCentroid;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Support\IndianStates;
use App\Support\Pincode;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;

/**
 * Delivery Areas: a pincode the list does not hold yet. The seller gives its
 * city and state here; it joins the pincode list when the areas are saved,
 * as a pincode on its own. A pincode the list holds is chosen in the
 * State, City and Pincode dropdowns instead.
 */
trait AddsNewPincodes
{
    public string $pincodeTerm = '';

    public string $newCity = '';

    public string $newState = '';

    /**
     * Checked by addNewPincode() and written only there, so it is locked.
     *
     * @var array<array-key, array{city: string, state: string}> pincode => where it is
     */
    #[Locked]
    public array $newPlaces = [];

    public function addNewPincode(): void
    {
        $pincode = Pincode::normalise($this->pincodeTerm);

        if (! Pincode::isValid($pincode)) {
            $this->fail('pincodeTerm', Pincode::MESSAGE);

            return;
        }

        $known = $this->typedPincodeRow();

        if ($known !== null) {
            $this->fail('pincodeTerm', $this->knownPincodeMessage($known));

            return;
        }

        if (isset($this->newPlaces[$pincode])) {
            $this->reset('pincodeTerm');

            return;
        }

        $this->validateNamingFirstInvalid([
            'newCity' => ['required', 'string', 'max:80'],
            'newState' => ['required', 'string', Rule::in(IndianStates::ALL)],
        ], [
            'newCity.required' => 'Enter the city or district of this pincode.',
            'newCity.max' => 'A city name cannot exceed 80 characters.',
            'newState.required' => 'Choose the state or union territory of this pincode.',
            'newState.in' => 'Choose a state or union territory from the list.',
        ], ['newCity', 'newState']);

        $this->newPlaces[$pincode] = ['city' => trim($this->newCity), 'state' => $this->newState];
        $this->reset('newCity', 'newState', 'pincodeTerm');
        $this->resetErrorBag('pincodeTerm');
    }

    public function removeNewPincode(string $pincode): void
    {
        unset($this->newPlaces[$pincode]);
    }

    /** The typed pincode when it is complete, new to the list and not added yet, so its place must be asked. */
    private function pincodeToPlace(): ?string
    {
        $pincode = Pincode::normalise($this->pincodeTerm);

        return Pincode::isValid($pincode) && ! isset($this->newPlaces[$pincode]) && $this->typedPincodeRow() === null
            ? $pincode : null;
    }

    /** The list's row of the typed pincode, when it is complete and in the list. */
    private function typedPincodeRow(): ?PincodeCentroid
    {
        $pincode = Pincode::normalise($this->pincodeTerm);

        return Pincode::isValid($pincode) ? app(PincodeRepositoryContract::class)->centroid($pincode) : null;
    }

    private function knownPincodeMessage(PincodeCentroid $row): string
    {
        return "{$row->pincode} is already in our list ({$row->label()}). Choose it with the State, City and Pincode dropdowns above.";
    }
}
