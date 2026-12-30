<?php

declare(strict_types=1);

namespace Modules\Customer\Place\Livewire;

use App\Enums\BusinessType;
use App\Models\Seller;
use App\Places\TypePages;
use App\Repositories\Contracts\NearbyPlaceRepositoryContract;
use App\Serviceability\ServiceabilityChecker;
use App\Support\CustomerLocation;
use App\Support\NearbyPlace;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Customer\Shell\Concerns\ReadsCustomerLocation;

/**
 * `/places/{id}` — one place's details, map and "also nearby" strip.
 *
 * Same id rules as the store profile: mount() takes the scalar, the lookup
 * goes through findPubliclyListed() (APPROVED only) and anything else is
 * abort(404). It is re-resolved on every render so a place suspended
 * mid-session stops being readable at once.
 */
#[Layout('customer::layouts.app')]
final class PlaceDetails extends Component
{
    use ReadsCustomerLocation;

    public const TABS = ['overview' => 'Overview', 'hours' => 'Opening hours', 'reviews' => 'Reviews'];

    #[Locked]
    public int $placeId = 0;

    public string $tab = 'overview';

    public function mount(int $id): void
    {
        $this->placeId = $id;

        // Resolved now so a place that is not publicly listed 404s on arrival.
        $page = TypePages::ownPageOf($this->place()->store);

        // A petrol pump and a market yard trader have a page of their own.
        if ($page !== null) {
            $this->redirect($page);
        }
    }

    public function showTab(string $tab): void
    {
        $this->tab = array_key_exists($tab, self::TABS) ? $tab : 'overview';
    }

    public function render(): View
    {
        $place = $this->place();
        $pincode = $this->locationPincode();

        return view('customer::place.details', [
            'place' => $place,
            'store' => $place->store,
            'notSoldTo' => $this->sellsTo($place->store, $pincode) ? null : $pincode,
            'related' => app(NearbyPlaceRepositoryContract::class)
                ->alsoNearby($place->store, $pincode, 3, app(CustomerLocation::class)->gps()),
        ])->title($place->store->store_name.' | Nearby Places');
    }

    /** Nearby Places lists stores that do not, so their page must say it. Guests come to a lodge, so it serves no area. */
    private function sellsTo(Seller $store, ?string $pincode): bool
    {
        return $pincode === null || $store->businessType() === BusinessType::Lodging
            || app(ServiceabilityChecker::class)->coversPincode($store, $pincode);
    }

    private function place(): NearbyPlace
    {
        return app(NearbyPlaceRepositoryContract::class)
            ->find($this->placeId, $this->locationPincode(), app(CustomerLocation::class)->gps()) ?? abort(404);
    }
}
