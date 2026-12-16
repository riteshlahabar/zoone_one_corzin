<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Enums\CommissionStage;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * The one definition of money earned, shared by orders and bookings (point 79):
 * the status says the stage (see CommissionStage), and what is earned is dated
 * by the day it was delivered or completed, never by the day it was placed.
 *
 * A model using this declares: protected const EARNED_AT, the column that day
 * is stamped in, and casts `status` to an enum with a commissionStage().
 */
trait EarnsCommission
{
    #[Scope]
    protected function inCommissionStage(Builder $query, CommissionStage $stage): void
    {
        $statuses = array_filter(
            $this->getCasts()['status']::cases(),
            fn ($status): bool => $status->commissionStage() === $stage,
        );

        $query->whereIn($query->qualifyColumn('status'), array_column($statuses, 'value'));
    }

    /** Earned in the window; a null bound is open. */
    #[Scope]
    protected function earned(Builder $query, ?DateTimeInterface $from = null, ?DateTimeInterface $to = null): void
    {
        $earnedAt = $query->qualifyColumn(static::EARNED_AT);

        $query->inCommissionStage(CommissionStage::Earned)
            ->when($from !== null, fn (Builder $q) => $q->where($earnedAt, '>=', $from))
            ->when($to !== null, fn (Builder $q) => $q->where($earnedAt, '<=', $to));
    }

    /** Null while an online payment is awaited: nothing is expected from it yet. */
    protected function commissionStage(): Attribute
    {
        return Attribute::get(fn (): ?CommissionStage => $this->status->commissionStage());
    }
}
