<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\SubscriptionStatus;
use App\Models\SellerSubscription;
use App\Repositories\Contracts\SubscriptionReportRepositoryContract;
use App\Support\Money;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class SubscriptionReportRepository implements SubscriptionReportRepositoryContract
{
    public function totals(?DateTimeInterface $from = null, ?DateTimeInterface $to = null): array
    {
        $confirmed = $this->confirmed($from, $to);

        return [
            'revenuePaise' => Money::fromDecimal((clone $confirmed)->sum('price') ?? 0)->toPaise(),
            'couponDiscountPaise' => Money::fromDecimal((clone $confirmed)->sum('coupon_discount') ?? 0)->toPaise(),
            'sold' => (clone $confirmed)->count(),
            'running' => SellerSubscription::query()->runningAt(now())->count(),
            'expiringSoon' => SellerSubscription::query()->runningAt(now())->where('ends_at', '<=', now()->addDays(7))->count(),
            'pending' => SellerSubscription::query()->where('status', SubscriptionStatus::Pending->value)->count(),
        ];
    }

    public function byPlan(?DateTimeInterface $from = null, ?DateTimeInterface $to = null): Collection
    {
        return $this->confirmed($from, $to)
            ->select('plan_name')
            ->selectRaw('COUNT(*) as sold')
            ->selectRaw('ROUND(COALESCE(SUM(price), 0) * 100) as revenue')
            ->groupBy('plan_name')
            ->orderByDesc('revenue')
            ->toBase()
            ->get();
    }

    public function confirmedIn(DateTimeInterface $from, DateTimeInterface $to): Collection
    {
        return $this->confirmed($from, $to)->toBase()
            ->selectRaw('decided_at, ROUND(price * 100) as price_paise')->get();
    }

    private function confirmed(?DateTimeInterface $from, ?DateTimeInterface $to): Builder
    {
        return SellerSubscription::query()
            ->where('status', SubscriptionStatus::Active->value)
            ->when($from !== null, fn (Builder $q) => $q->where('decided_at', '>=', $from))
            ->when($to !== null, fn (Builder $q) => $q->where('decided_at', '<=', $to));
    }
}
