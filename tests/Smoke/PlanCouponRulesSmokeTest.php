<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Subscription\RequestSubscriptionAction;
use App\Actions\SubscriptionCoupon\QuoteSubscriptionCouponAction;
use App\Enums\SubscriptionStatus;
use App\Exceptions\SubscriptionCouponRejectedException;
use App\Models\SellerSubscription;
use App\SubscriptionCoupon\SubscriptionCouponPricing;
use App\Support\IstDate;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Modules\Seller\Subscription\Livewire\SubscriptionPlans;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Smoke\Concerns\BuildsASellerCatalog;
use Tests\Smoke\Concerns\MakesPlanCoupons;
use Tests\TestCase;

/**
 * Plan coupons: what they take off, and every rule checked when one is applied
 * and again when the payment starts.
 *
 *   php artisan test --filter=PlanCouponRulesSmokeTest
 */
final class PlanCouponRulesSmokeTest extends TestCase
{
    use BuildsASellerCatalog, MakesPlanCoupons, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-plan-coupon-rules');
        $this->payOnline();
    }

    /** @return array<string, array{array<string, mixed>, int, int, bool}> coupon, plan price, discount, trimmed */
    public static function prices(): array
    {
        return [
            'half of 999' => [['percent_off' => 50], 99900, 49950, false],
            'a percentage is rounded down to a whole paisa' => [['percent_off' => 33], 99999, 32999, false],
            'capped by the maximum discount' => [['percent_off' => 50, 'max_discount_paise' => 20000], 99900, 20000, false],
            'flat' => [['type' => 'flat', 'percent_off' => null, 'flat_off_paise' => 25050], 99900, 25050, false],
            'flat never above the price' => [['type' => 'flat', 'percent_off' => null, 'flat_off_paise' => 500000], 99900, 99900, false],
            'the whole price' => [['percent_off' => 100], 99900, 99900, false],
            'less than a rupee left becomes one rupee' => [['percent_off' => 99], 4900, 4800, true],
            'exactly one rupee left' => [['percent_off' => 99], 10000, 9900, false],
        ];
    }

    /** @param  array<string, mixed>  $coupon */
    #[DataProvider('prices')]
    public function test_the_discount_is_exact_in_paise(array $coupon, int $price, int $discount, bool $trimmed): void
    {
        $quote = SubscriptionCouponPricing::quote($this->planCoupon($coupon), Money::fromPaise($price));

        $this->assertSame($discount, $quote->discount->toPaise());
        $this->assertSame($price - $discount, $quote->total()->toPaise());
        $this->assertSame($trimmed, $quote->trimmed);
    }

    public function test_a_coupon_that_could_take_nothing_off_is_refused(): void
    {
        $this->expectException(SubscriptionCouponRejectedException::class);

        SubscriptionCouponPricing::quote($this->planCoupon(), Money::fromPaise(100));
    }

    public function test_each_rule_is_refused_with_its_own_message(): void
    {
        $plan = $this->plan();
        $other = $this->plan('Starter', '499');
        $coupon = $this->planCoupon();

        $this->applied($this->owner, $plan, '')->assertHasErrors('couponCode')->assertSee('Enter a coupon code.');
        $this->applied($this->owner, $plan, 'no spaces!')->assertSee('4 to 20 letters and digits');
        $this->applied($this->owner, $plan, 'NOSUCH1')->assertSee('not a valid plan coupon')->assertDispatched('crud-focus-invalid', field: 'couponCode');

        $coupon->update(['is_active' => false]);
        $this->applied($this->owner, $plan)->assertSee('not active right now');

        $coupon->update(['is_active' => true, 'starts_on' => IstDate::today()->addDay()]);
        $this->applied($this->owner, $plan)->assertSee('can be used from '.IstDate::date(IstDate::today()->addDay()));

        $coupon->update(['starts_on' => null, 'ends_on' => IstDate::today()->subDay()]);
        $this->applied($this->owner, $plan)->assertSee('ended on '.IstDate::date(IstDate::today()->subDay()));

        // The last day itself still counts, until midnight IST.
        $coupon->update(['ends_on' => IstDate::today()]);
        $this->applied($this->owner, $plan)->assertHasNoErrors()->assertSee('PLAN50 applied');

        $coupon->update(['applies_to_all_plans' => false]);
        $coupon->plans()->sync([$other->id]);
        $this->applied($this->owner, $plan)->assertSee('cannot be used on the Growth plan');
        $this->applied($this->owner, $other, ' plan50 ')->assertHasNoErrors()->assertSee('PLAN50 applied');

        // The last chosen plan going away does not open the coupon to every plan.
        $coupon->plans()->sync([]);
        $this->applied($this->owner, $plan)->assertHasErrors('couponCode');
    }

    public function test_apply_shows_the_sum_before_paying_and_remove_puts_it_back(): void
    {
        $this->planCoupon();

        $this->applied($this->owner, $this->plan())
            ->assertSeeHtmlInOrder(['Growth plan, 1 month', '₹999.00', 'Coupon discount', '₹499.50', 'Total to pay', '₹499.50', 'Pay ₹499.50 now'])
            ->assertDontSee('GST')
            ->call('removeCoupon')
            ->assertDontSee('Coupon discount')
            ->assertSee('Pay ₹999.00 now');
    }

    public function test_a_free_plan_has_no_coupon_box(): void
    {
        $this->planCoupon();

        $this->applied($this->owner, $this->plan('Free', '0'))->assertDontSee('Coupon code')->assertSet('appliedCoupon', '');
    }

    public function test_the_browser_cannot_set_the_coupon_or_the_total(): void
    {
        $page = Livewire::actingAs($this->owner)->test(SubscriptionPlans::class);

        foreach (['appliedCoupon' => 'PLAN50', 'shownTotalPaise' => 1] as $property => $value) {
            try {
                $page->set($property, $value);
                $this->fail("{$property} could be set from the browser.");
            } catch (CannotUpdateLockedPropertyException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_a_typed_code_that_was_not_applied_stops_the_payment(): void
    {
        $this->planCoupon();

        Livewire::actingAs($this->owner)->test(SubscriptionPlans::class)
            ->call('choose', $this->plan()->id)->set('couponCode', 'PLAN50')
            ->call('subscribe')->assertSee('not applied yet')->assertNotDispatched('zo-razorpay-open');

        $this->assertSame(0, SellerSubscription::query()->count());
    }

    public function test_a_coupon_that_changed_after_applying_is_never_charged_silently(): void
    {
        $plan = $this->plan();
        $coupon = $this->planCoupon();

        // Ended between apply and pay: the full price is shown, nothing is started.
        $page = $this->applied($this->owner, $plan);
        $this->travel(2)->days();
        $coupon->update(['ends_on' => IstDate::today()->subDay()]);
        $page->call('subscribe')->assertSee('ended on')->assertSee('Pay ₹999.00 now')->assertNotDispatched('zo-razorpay-open');

        // Edited: the new total is shown first and paid on the next press.
        $coupon->update(['ends_on' => null]);
        $page = $this->applied($this->owner, $plan);
        $coupon->update(['percent_off' => 10]);
        $page->call('subscribe')->assertSee('The total is now ₹899.10')->assertNotDispatched('zo-razorpay-open');
        $this->assertSame(0, SellerSubscription::query()->count());

        $page->call('subscribe')->assertDispatched('zo-razorpay-open');
        $this->assertSame(89910, SellerSubscription::query()->sole()->price_paise);
    }

    public function test_the_locked_check_refuses_what_changed_at_the_last_moment(): void
    {
        $plan = $this->plan();
        $coupon = $this->planCoupon();
        $shown = app(QuoteSubscriptionCouponAction::class)->handle($this->store, $plan, 'PLAN50');

        foreach ([['percent_off' => 10], ['is_active' => false]] as $change) {
            $coupon->update($change);

            try {
                app(RequestSubscriptionAction::class)->handle($this->store, $plan, null, $this->owner, $shown);
                $this->fail('A changed coupon was accepted.');
            } catch (SubscriptionCouponRejectedException) {
                $this->assertSame(0, SellerSubscription::query()->count());
            }
        }
    }

    public function test_wrong_codes_are_slowed_down(): void
    {
        $plan = $this->plan();
        $this->planCoupon();

        foreach (range(1, 10) as $try) {
            $this->applied($this->owner, $plan, 'WRONG'.$try);
        }

        $this->applied($this->owner, $plan)->assertSee('Too many wrong codes');
    }

    public function test_bank_transfer_pays_the_discounted_total_and_counts_when_confirmed(): void
    {
        config(['payment.driver' => 'offline']);
        $this->planCoupon();

        $page = $this->applied($this->owner, $this->plan());
        $page->call('subscribe')->assertHasErrors('paymentReference')->assertSee('PLAN50 applied')
            ->assertDispatched('crud-focus-invalid', field: 'paymentReference');
        $page->set('paymentReference', 'UTR 998877')->call('subscribe')->assertHasNoErrors();

        $request = $this->latestRequest($this->store);
        $this->assertSame([SubscriptionStatus::Pending, 49950, 49950], [$request->status, $request->price_paise, $request->coupon_discount_paise]);
        $this->assertSame(0, $this->uses());
    }
}
