<?php

declare(strict_types=1);

namespace Modules\Customer\Catalog\Livewire\Concerns;

use App\Models\Address;
use App\Models\Seller;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Serviceability\ServiceabilityChecker;
use App\Support\Pincode;

/**
 * The "check delivery availability" box on the item detail screen.
 *
 * It does not decide anything itself. The typed PIN code is wrapped in an
 * unsaved Address — nothing is written, and the row has no coordinates — so
 * App\Serviceability\ServiceabilityChecker applies its documented un-pinned
 * fallback (the store's own pincode must match) rather than this screen
 * inventing a second, looser rule.
 */
trait ChecksDeliveryPincode
{
    public string $pincode = '';

    /** null until a PIN has been checked, then whether the store reaches it. */
    public ?bool $deliverable = null;

    protected function resolveDeliverability(Seller $seller): void
    {
        $this->deliverable = app(ServiceabilityChecker::class)->check(
            $seller,
            new Address(['pincode' => $this->pincode]),
        );

        // "Does not deliver" would be a guess: without the pincode's city and
        // state, a store covering that state cannot be matched.
        if (! $this->deliverable && app(PincodeRepositoryContract::class)->centroid($this->pincode) === null) {
            $this->deliverable = null;
            $this->addError('pincode', Pincode::unknownMessage($this->pincode));
        }
    }

    /** Re-typing the PIN clears the previous verdict rather than contradicting it. */
    public function updatedPincode(): void
    {
        $this->deliverable = null;
    }
}
