<?php

declare(strict_types=1);

namespace Modules\Customer\Service\Livewire\Concerns;

use App\Coupon\BookingCoupon;
use App\Coupon\CouponQuote;
use App\Enums\CouponAppliesTo;
use App\Exceptions\CouponRejectedException;
use App\Models\Item;
use App\Repositories\Contracts\CouponRepositoryContract;
use App\Support\IstDate;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Modules\Customer\Service\Support\BookingDraft;
use Modules\Customer\Shell\PendingCoupon;

/**
 * The coupon box on the booking review. A code is text, never money: it is
 * checked by BookingCoupon against the provider's own coupons and the price of
 * the chosen services, kept in the session draft once it passes, and checked again by
 * PlaceBookingAction.
 *
 * Requires the host to provide service() and bundle(): BookingCheckout does.
 */
trait AppliesBookingCoupon
{
    public string $couponCode = '';

    /**
     * The coupon the page took off the price when it was last drawn. Locked:
     * the browser holds it but cannot change it.
     *
     * @var array{id: int, code: string}|null
     */
    #[Locked]
    public ?array $shownCoupon = null;

    public function applyCoupon(): void
    {
        $code = strtoupper(trim($this->couponCode));
        $this->resetValidation('couponCode');

        $problem = match (true) {
            $code === '' => 'Enter a coupon code, or apply one of the available offers.',
            preg_match('/^[A-Z0-9]{4,20}$/', $code) !== 1 => 'Coupon codes are 4 to 20 letters and digits, no spaces.',
            default => null,
        };

        if ($problem === null) {
            try {
                app(BookingCoupon::class)->check($this->service()->seller, $code, $this->bundle()->price(), (int) Auth::id());
                app(BookingDraft::class)->merge($this->serviceId, ['coupon_code' => $code]);
                $this->couponCode = '';

                return;
            } catch (CouponRejectedException $e) {
                $problem = $e->getMessage();
            }
        }

        $this->addError('couponCode', $problem);
        $this->dispatch('crud-focus-invalid', field: 'couponCode');
    }

    public function applyOffer(string $code): void
    {
        $this->couponCode = $code;
        $this->applyCoupon();
    }

    public function removeCoupon(): void
    {
        app(BookingDraft::class)->merge($this->serviceId, ['coupon_code' => null]);
        $this->resetValidation('couponCode');
    }

    /** A code from a store link (`?coupon=`) is tried once here. */
    private function applyPendingCoupon(): void
    {
        $draft = app(BookingDraft::class)->get($this->serviceId);
        $code = empty($draft['coupon_code']) ? app(PendingCoupon::class)->take((int) $this->service()->seller_id) : null;

        if ($code !== null) {
            $this->applyOffer($code);
        }
    }

    private function appliedCode(): ?string
    {
        $code = app(BookingDraft::class)->get($this->serviceId)['coupon_code'] ?? null;

        return $code === null || $code === '' ? null : (string) $code;
    }

    private function couponQuote(Item $service): ?CouponQuote
    {
        $this->dropDeletedCoupon();
        $quote = app(BookingCoupon::class)->quote($service->seller, $this->appliedCode(), $this->bundle()->price(), (int) Auth::id());
        $this->shownCoupon = $quote?->applies()
            ? ['id' => (int) $quote->coupon->id, 'code' => (string) $quote->coupon->code]
            : null;

        return $quote;
    }

    /**
     * A code whose coupon the shop deleted comes off the booking. One that is
     * switched off, ended or used up is still there and stays, with its reason.
     */
    private function dropDeletedCoupon(): void
    {
        $code = $this->appliedCode();

        if ($code !== null && app(CouponRepositoryContract::class)->findByCodeForSeller($code, (int) $this->service()->seller_id) === null) {
            app(BookingDraft::class)->merge($this->serviceId, ['coupon_code' => null]);
        }
    }

    /**
     * Confirm booking stops once when the page still shows the lower price of
     * a coupon that was deleted since; the next press books at the normal price.
     */
    private function shownCouponIsDeleted(): bool
    {
        $this->dropDeletedCoupon();
        $shown = $this->shownCoupon;

        // Another code in the draft is one the customer applied since, in another tab.
        if ($shown === null || ! in_array($this->appliedCode(), [null, $shown['code']], true)
            || app(CouponRepositoryContract::class)->findForSeller($shown['id'], (int) $this->service()->seller_id) !== null) {
            return false;
        }

        // Still in the draft when the shop made the same code again: that one is not what was shown.
        if ($this->appliedCode() !== null) {
            app(BookingDraft::class)->merge($this->serviceId, ['coupon_code' => null]);
        }

        $this->addError('couponCode', "Coupon {$shown['code']} is no longer available, so the normal price is shown now. Check it and confirm the booking again.");
        $this->dispatch('crud-focus-invalid', field: 'couponCode');

        return true;
    }

    private function couponOffers(Item $service): Collection
    {
        return app(CouponRepositoryContract::class)
            ->liveForSeller((int) $service->seller_id, IstDate::now(), CouponAppliesTo::Services);
    }
}
