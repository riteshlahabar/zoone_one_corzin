<?php

declare(strict_types=1);

namespace Modules\Customer\Lodging\Livewire\Concerns;

use App\Coupon\CouponQuote;
use App\Coupon\LodgingCoupon;
use App\Enums\CouponAppliesTo;
use App\Exceptions\CouponRejectedException;
use App\Lodging\PickedRooms;
use App\Models\Coupon;
use App\Models\Seller;
use App\Repositories\Contracts\CouponRepositoryContract;
use App\Support\IstDate;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Locked;
use Modules\Customer\Shell\PendingCoupon;

/**
 * The coupon box on Review and pay, as on a service booking's review. A code
 * is text, never money: LodgingCoupon checks it against the lodge's own coupons
 * and the total of the rooms on the page, each time the page is drawn, and
 * PlaceLodgingBookingAction checks it again.
 *
 * An applied code also waits in PendingCoupon, like one chosen at "Apply
 * offer", until the stay is booked or the coupon removed. So a refresh and
 * signing in keep it; a guest's is checked again for the customer who signed in.
 *
 * Requires the host to provide storeId, store(), customer() and chosenRooms().
 */
trait AppliesLodgingCoupon
{
    public string $couponCode = '';

    /**
     * The coupon the page shows, which is the one that gets booked. Locked:
     * the browser holds it but cannot change it.
     *
     * @var array{id: int, code: string}|null
     */
    #[Locked]
    public ?array $appliedCoupon = null;

    public function applyCoupon(): void
    {
        $this->resetValidation('couponCode');
        $chosen = $this->chosenRooms();

        // A room has gone: the page is back at the list and says so.
        if ($chosen !== null) {
            $this->tryCoupon($chosen);
        }
    }

    public function applyOffer(string $code): void
    {
        $this->couponCode = $code;
        $this->applyCoupon();
    }

    public function removeCoupon(): void
    {
        $this->forgetCoupon();
        $this->resetValidation('couponCode');
    }

    /** For render(): what the coupon takes off these rooms now. One that waits is tried once. */
    private function couponQuote(Seller $lodge, PickedRooms $chosen): ?CouponQuote
    {
        $waiting = $this->appliedCoupon === null ? app(PendingCoupon::class)->take($this->storeId) : null;

        if ($waiting !== null) {
            $this->couponCode = $waiting;
            $this->tryCoupon($chosen);
        }

        if ($this->appliedCoupon === null) {
            return null;
        }

        $quote = app(LodgingCoupon::class)->quote($lodge, $this->appliedCoupon['id'], $chosen->found->total(), $this->couponCustomer());

        if ($quote === null) {
            $this->sayCouponIsDeleted($this->appliedCoupon['code']);
        }

        return $quote;
    }

    /** @return Collection<int, Coupon> the lodge's coupons usable now */
    private function couponOffers(): Collection
    {
        return app(CouponRepositoryContract::class)->liveForSeller($this->storeId, IstDate::now(), CouponAppliesTo::Services);
    }

    /** Once the stay is booked it has its own copy. */
    private function forgetCoupon(): void
    {
        $this->appliedCoupon = null;
        app(PendingCoupon::class)->take($this->storeId);
    }

    private function tryCoupon(PickedRooms $chosen): void
    {
        $code = strtoupper(trim($this->couponCode));

        $problem = match (true) {
            $code === '' => 'Enter a coupon code, or apply one of the available offers.',
            preg_match('/^[A-Z0-9]{4,20}$/D', $code) !== 1 => 'Coupon codes are 4 to 20 letters and digits, no spaces.',
            default => null,
        };

        if ($problem === null) {
            try {
                $coupon = app(LodgingCoupon::class)->check($this->store(), $code, $chosen->found->total(), $this->couponCustomer())->coupon;
                $this->appliedCoupon = ['id' => (int) $coupon->id, 'code' => (string) $coupon->code];
                $this->couponCode = '';
                app(PendingCoupon::class)->remember($this->storeId, $coupon->code);

                return;
            } catch (CouponRejectedException $e) {
                $problem = $e->getMessage();
            }
        }

        $this->addError('couponCode', $problem);
        $this->dispatch('crud-focus-invalid', field: 'couponCode');
    }

    /** Paying stopped once if it was asked for; the next press books at the price shown now. */
    private function sayCouponIsDeleted(string $code): void
    {
        $this->forgetCoupon();
        $this->resetErrorBag('couponCode');
        $this->addError('couponCode', "Coupon {$code} is no longer available, so the normal price is shown now. Check it before you pay.");
        $this->dispatch('crud-focus-invalid', field: 'couponCode');
    }

    /** 0 for a guest, who has used nothing yet as far as the page knows. */
    private function couponCustomer(): int
    {
        return (int) $this->customer()?->id;
    }
}
