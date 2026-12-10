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
use App\Support\Money;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Modules\Customer\Service\Support\BookingDraft;
use Modules\Customer\Shell\PendingCoupon;

/**
 * The coupon box on the booking review. A code is text, never money: it is
 * checked by BookingCoupon against the provider's own coupons and the package
 * price, kept in the session draft once it passes, and checked again by
 * PlaceBookingAction.
 *
 * Requires the host to provide service() and the draft: BookingCheckout does.
 */
trait AppliesBookingCoupon
{
    public string $couponCode = '';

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
                app(BookingCoupon::class)->check($this->service()->seller, $code, $this->packagePrice(), (int) Auth::id());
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
        return app(BookingCoupon::class)->quote($service->seller, $this->appliedCode(), $this->packagePrice(), (int) Auth::id());
    }

    private function couponOffers(Item $service): Collection
    {
        return app(CouponRepositoryContract::class)
            ->liveForSeller((int) $service->seller_id, IstDate::now(), CouponAppliesTo::Services);
    }

    private function packagePrice(): Money
    {
        $service = $this->service();
        $package = $service->packages->firstWhere('id', app(BookingDraft::class)->packageId($service->id)) ?? $service->packages->first();

        return Money::fromPaise((int) ($package?->price_paise ?? 0));
    }
}
