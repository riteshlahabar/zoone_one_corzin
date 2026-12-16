<?php

declare(strict_types=1);

namespace Modules\Seller\Store\Livewire\Concerns;

use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Support\IndianStates;
use App\Support\Pincode;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;

/**
 * Sales coverage: a pincode the list does not hold yet. The seller gives its
 * city and state here; it joins the pincode list when the coverage is saved.
 */
trait AddsNewPincodes
{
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
        $pincode = $this->pincodeToPlace();

        if ($pincode === null) {
            $this->addPincode($this->pincodeTerm);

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
        $this->choosePincode($pincode);
        $this->reset('newCity', 'newState');
    }

    /** The typed pincode when it is complete but not in the list, so its place must be asked. */
    private function pincodeToPlace(): ?string
    {
        $pincode = Pincode::normalise($this->pincodeTerm);

        return Pincode::isValid($pincode)
            && ! isset($this->newPlaces[$pincode])
            && app(PincodeRepositoryContract::class)->centroid($pincode) === null ? $pincode : null;
    }
}
