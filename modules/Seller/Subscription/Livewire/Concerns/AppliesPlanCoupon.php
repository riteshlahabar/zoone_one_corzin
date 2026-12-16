<?php

declare(strict_types=1);

namespace Modules\Seller\Subscription\Livewire\Concerns;

use App\Actions\SubscriptionCoupon\QuoteSubscriptionCouponAction;
use App\Exceptions\SubscriptionCouponRejectedException;
use App\Models\SubscriptionPlan;
use App\SubscriptionCoupon\SubscriptionCouponQuote;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;

/**
 * The coupon box on the plan being paid for. The browser only ever sends a
 * typed code: the discount is worked out on the server each time the page is
 * drawn, and once more under a lock when the payment starts.
 *
 * Expects the host to provide store() and chosenPlan().
 */
trait AppliesPlanCoupon
{
    private const WRONG_CODES_A_MINUTE = 10;

    public string $couponCode = '';

    /** The code that passed, which the browser cannot change. */
    #[Locked]
    public string $appliedCoupon = '';

    /** The total the seller was last shown with it, in paise. */
    #[Locked]
    public int $shownTotalPaise = 0;

    public function applyCoupon(): void
    {
        $plan = $this->chosenPlan();

        if ($plan === null || $plan->isFree()) {
            return;
        }

        $this->resetValidation('couponCode');
        $code = strtoupper(trim($this->couponCode));
        $attempts = 'plan-coupon:'.(int) auth()->id();

        $problem = match (true) {
            $code === '' => 'Enter a coupon code.',
            preg_match('/^[A-Z0-9]{4,20}$/', $code) !== 1 => 'Coupon codes are 4 to 20 letters and digits, no spaces.',
            RateLimiter::tooManyAttempts($attempts, self::WRONG_CODES_A_MINUTE) => 'Too many wrong codes. Try again in '.RateLimiter::availableIn($attempts).' seconds.',
            default => null,
        };

        if ($problem !== null) {
            $this->refuseCoupon($problem);

            return;
        }

        try {
            $quote = app(QuoteSubscriptionCouponAction::class)->handle($this->store(), $plan, $code);
        } catch (SubscriptionCouponRejectedException $e) {
            RateLimiter::hit($attempts);
            $this->refuseCoupon($e->getMessage());

            return;
        }

        $this->appliedCoupon = $quote->coupon->code;
        $this->shownTotalPaise = $quote->total()->toPaise();
        $this->couponCode = '';
    }

    public function removeCoupon(): void
    {
        $this->reset('couponCode', 'appliedCoupon', 'shownTotalPaise');
        $this->resetValidation('couponCode');
    }

    /**
     * Whether payment may go ahead with what is on screen. False, with the
     * reason in the coupon box, when a typed code was never applied, when the
     * applied one stopped being usable, or when it now gives another total.
     */
    private function couponIsSettled(?SubscriptionCouponQuote $quote): bool
    {
        if ($quote !== null && $quote->total()->toPaise() !== $this->shownTotalPaise) {
            $this->refuseCoupon(SubscriptionCouponRejectedException::priceChanged($quote->total())->getMessage());
        } elseif ($quote === null && trim($this->couponCode) !== '' && ! $this->getErrorBag()->has('couponCode')) {
            $this->refuseCoupon('This code is not applied yet. Press Apply, or clear the box to pay the full price.');
        }

        return ! $this->getErrorBag()->has('couponCode');
    }

    /** The applied coupon on this plan today, or null when none is applied or it no longer fits. */
    private function couponQuote(?SubscriptionPlan $plan): ?SubscriptionCouponQuote
    {
        if ($plan === null || $this->appliedCoupon === '') {
            return null;
        }

        try {
            return app(QuoteSubscriptionCouponAction::class)->handle($this->store(), $plan, $this->appliedCoupon);
        } catch (SubscriptionCouponRejectedException $e) {
            $this->takeOffCoupon($e->getMessage());

            return null;
        }
    }

    /** The coupon stopped being usable: back to the full price, with the reason. */
    private function takeOffCoupon(string $reason): void
    {
        $code = $this->appliedCoupon;
        $this->removeCoupon();
        $this->couponCode = $code;
        $this->refuseCoupon("{$reason} The full price is shown.");
    }

    private function refuseCoupon(string $problem): void
    {
        $this->addError('couponCode', $problem);
        $this->dispatch('crud-focus-invalid', field: 'couponCode');
    }
}
