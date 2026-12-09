<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\SubscriptionStatus;
use App\Models\SellerSubscription;
use App\Repositories\Contracts\SubscriptionReportRepositoryContract;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class SubscriptionReportRepository implements SubscriptionReportRepositoryContract
{
    public function totals(?DateTimeInterface $from = null, ?DateTimeInterface $to = null): array
    {
        $confirmed = $this->confirmed($from, $to);

        return [
            'revenuePaise' => (int) (clone $confirmed)->sum('price_paise'),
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
            ->selectRaw('COALESCE(SUM(price_paise), 0) as revenue')
            ->groupBy('plan_name')
            ->orderByDesc('revenue')
            ->toBase()
            ->get();
    }

    public function confirmedIn(DateTimeInterface $from, DateTimeInterface $to): Collection
    {
        return $this->confirmed($from, $to)->toBase()->get(['decided_at', 'price_paise']);
    }

    private function confirmed(?DateTimeInterface $from, ?DateTimeInterface $to): Builder
    {
        return SellerSubscription::query()
            ->where('status', SubscriptionStatus::Active->value)
            ->when($from !== null, fn (Builder $q) => $q->where('decided_at', '>=', $from))
            ->when($to !== null, fn (Builder $q) => $q->where('decided_at', '<=', $to));
    }
}
