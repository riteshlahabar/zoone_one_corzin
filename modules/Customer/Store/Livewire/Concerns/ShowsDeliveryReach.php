<?php

declare(strict_types=1);

namespace Modules\Customer\Store\Livewire\Concerns;

use App\Models\Seller;
use App\Repositories\Contracts\AddressRepositoryContract;
use App\Serviceability\Haversine;
use App\Serviceability\ServiceabilityChecker;
use Illuminate\Support\Facades\Auth;

/**
 * "Does this store reach me, and how far away is it" for the store profile.
 *
 * Both answers are delegated: ServiceabilityChecker owns the zone rule and
 * Haversine owns the maths. All this trait does is find the signed-in
 * customer's own default address — scoped to Auth::id() inside
 * AddressRepository, so no other account's pin can be measured — and hand the
 * two classes what they need.
 *
 * A guest, or a customer with an empty address book, gets null and the view
 * simply says nothing about reach.
 */
trait ShowsDeliveryReach
{
    /**
     * @return array{label: string, serviceable: bool, distance: ?string}|null
     */
    protected function deliveryReach(Seller $store): ?array
    {
        $customerId = (int) Auth::id();

        if ($customerId === 0) {
            return null;
        }

        $address = app(AddressRepositoryContract::class)->defaultForCustomer($customerId);

        if ($address === null) {
            return null;
        }

        $distance = $address->hasCoordinates() && $store->hasLocation()
            ? Haversine::kilometres(
                (float) $store->lat,
                (float) $store->lng,
                (float) $address->lat,
                (float) $address->lng,
            )
            : null;

        return [
            'label' => (string) ($address->label ?? 'your address'),
            'serviceable' => app(ServiceabilityChecker::class)->check($store, $address),
            'distance' => $distance === null ? null : number_format($distance, 1).' km',
        ];
    }
}
