<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Actions\Coupon\Data\CouponData;
use App\Actions\Coupon\SaveCouponAction;
use App\Exceptions\CouponRejectedException;
use App\Models\Coupon;
use App\Support\IstDate;
use Throwable;

/**
 * Seller coupons for the coupon smoke tests, saved through the real
 * SaveCouponAction. Default: SAVE10 — 10% off up to ₹100, both uses, live
 * since yesterday for a week, one use per customer, no total limit.
 */
trait MakesCoupons
{
    /** @param  array<string, mixed>  $overrides  CouponData input keys */
    private function makeCoupon(array $overrides = [], ?int $sellerId = null): Coupon
    {
        return app(SaveCouponAction::class)->handle($sellerId ?? (int) $this->store->id, CouponData::fromArray([
            'code' => 'SAVE10',
            'title' => '10% off',
            'type' => 'percent',
            'applies_to' => 'both',
            'percent_off' => 10,
            'max_discount_rupees' => '100',
            'flat_off_rupees' => null,
            'min_order_rupees' => '',
            'starts_at' => IstDate::now()->subDay()->format('Y-m-d\TH:i'),
            'ends_at' => IstDate::now()->addDays(7)->format('Y-m-d\TH:i'),
            'usage_limit' => '',
            'per_customer_limit' => 1,
            'first_order_only' => false,
            'is_active' => true,
            ...$overrides,
        ]))->refresh();
    }

    private function assertCouponRejected(callable $attempt, string $fragment): void
    {
        try {
            $attempt();
        } catch (CouponRejectedException $e) {
            $this->assertStringContainsString($fragment, $e->getMessage());

            return;
        } catch (Throwable $e) {
            $this->assertStringContainsString($fragment, $e->getMessage());

            return;
        }

        $this->fail("Expected a refusal containing \"{$fragment}\".");
    }
}
