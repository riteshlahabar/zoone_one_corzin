<?php

declare(strict_types=1);

namespace Modules\Customer\Offer\Livewire;

use App\Enums\BusinessType;
use App\Lodging\LodgingDoor;
use App\Models\Coupon;
use App\Repositories\Contracts\OfferRepositoryContract;
use App\Repositories\Contracts\ServiceRepositoryContract;
use App\Support\IstDate;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Customer\Offer\Support\OfferAudience;
use Modules\Customer\Offer\Support\OfferPresenter;
use Modules\Customer\Shell\PendingCoupon;

/**
 * `/offers/{id}` — one offer. `{id}` is a coupon id and is public, so it is
 * resolved through OfferRepository::findLiveOffer(): an expired, blocked or
 * used-up coupon, or one whose store does not trade, is a 404 — re-checked on
 * every render. The customer's pincode does not matter here: the store's own
 * page shows the same offers whatever it is, and its cards link to this page.
 *
 * The design's "claim code" form collected a name and mobile number; this
 * flow collects nothing. Shop now opens the store with `?coupon=CODE` (the
 * coupons feature applies it to that store's basket); Book now remembers the
 * code for that store and opens the chosen service, or a hotel's rooms; the
 * booking review applies it.
 */
#[Layout('customer::layouts.app')]
final class OfferDetails extends Component
{
    /** Bookable services listed under Book now. */
    public const SERVICES_SHOWN = 6;

    #[Locked]
    public int $offerId = 0;

    public function mount(int $id): void
    {
        $this->offerId = $id;
        $this->offer();
    }

    /** Book now: the service must be one of this store's bookable services. */
    public function bookService(int $serviceId): void
    {
        $offer = $this->offer();

        if (! OfferPresenter::forServices($offer) || ! array_key_exists($serviceId, $this->services($offer))) {
            abort(404);
        }

        app(PendingCoupon::class)->remember((int) $offer->seller_id, $offer->code);

        $this->redirectRoute('customer.services.show', ['id' => $serviceId, 'coupon' => $offer->code]);
    }

    /** Book now at a hotel: its rooms, while it takes bookings. */
    public function bookRooms(): void
    {
        $offer = $this->offer();

        if (! OfferPresenter::forServices($offer) || ! $this->takesRooms($offer)) {
            abort(404);
        }

        app(PendingCoupon::class)->remember((int) $offer->seller_id, $offer->code);

        $this->redirectRoute('customer.lodging.book', ['id' => (int) $offer->seller_id]);
    }

    public function render(): View
    {
        $offer = $this->offer();
        $isLodge = $offer->seller->businessType() === BusinessType::Lodging;

        return view('customer::offer.details', [
            'offer' => $offer,
            'store' => $offer->seller,
            'services' => OfferPresenter::forServices($offer) ? $this->services($offer) : [],
            'isLodge' => $isLodge,
            'takesRooms' => $isLodge && $this->takesRooms($offer),
            'distance' => app(OfferAudience::class)->distanceTo($offer->seller),
        ])->title($offer->title.' | Offers');
    }

    /** The booking page asks the same, so the button never leads to a 404. */
    private function takesRooms(Coupon $offer): bool
    {
        return app(LodgingDoor::class)->openStore((int) $offer->seller_id) !== null;
    }

    /** @return array<int, string> service id => name */
    private function services(Coupon $offer): array
    {
        $rows = app(ServiceRepositoryContract::class)->servicesForSellers([(int) $offer->seller_id])[(int) $offer->seller_id] ?? [];

        return array_slice(array_column($rows, 'name', 'id'), 0, self::SERVICES_SHOWN, true);
    }

    private function offer(): Coupon
    {
        return app(OfferRepositoryContract::class)->findLiveOffer($this->offerId, IstDate::now()) ?? abort(404);
    }
}
