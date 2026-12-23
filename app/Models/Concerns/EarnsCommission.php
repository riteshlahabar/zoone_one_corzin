<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Enums\CommissionStage;
use App\Enums\LedgerEntryType;
use DateTimeInterface;
use Illuminate\Contracts\Database\Query\Expression;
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

    /**
     * ZooneOne collected the money online, so the store's wallet was credited
     * its share. Cash the store took itself has a commission debit instead,
     * and a sale from before the wallet existed (10-12-2026) has neither.
     */
    #[Scope]
    protected function creditedToWallet(Builder $query): void
    {
        $query->whereHas('ledgerEntries', fn (Builder $q) => $q->where('type', LedgerEntryType::OrderEarning->value));
    }

    /**
     * Selects each money column again under its alias, empty on a row that earns
     * nothing (stage NotEarned) or is not expected to yet (no stage). The
     * snapshot stays on the row; only what a list shows is emptied. Column
     * names come from the repositories, never from a request.
     *
     * @param  array<string, string|Expression>  $columns  alias => stored column, or a figure worked out in SQL
     * @param  ?Builder  $alsoEmpty  ids of further rows with nothing to show yet
     */
    #[Scope]
    protected function withShown(Builder $query, array $columns, ?Builder $alsoEmpty = null): void
    {
        $nothing = array_column(array_filter(
            $this->getCasts()['status']::cases(),
            fn ($status): bool => in_array($status->commissionStage(), [null, CommissionStage::NotEarned], true),
        ), 'value');
        $grammar = $query->getQuery()->getGrammar();
        $marks = implode(', ', array_fill(0, count($nothing), '?'));

        $orEmpty = $alsoEmpty === null ? '' : sprintf(' OR %s IN (%s)', $grammar->wrap($query->qualifyColumn('id')), $alsoEmpty->toSql());
        $bindings = [...$nothing, ...($alsoEmpty?->getBindings() ?? [])];

        $query->select($query->qualifyColumn('*'));

        foreach ($columns as $alias => $column) {
            $query->selectRaw(sprintf(
                'CASE WHEN %s IN (%s)%s THEN NULL ELSE %s END as %s',
                $grammar->wrap($query->qualifyColumn('status')),
                $marks,
                $orEmpty,
                $grammar->wrap(is_string($column) ? $query->qualifyColumn($column) : $column),
                $grammar->wrap($alias),
            ), $bindings);
        }
    }

    /** Whether the snapshot's commission and payout are still earned or expected. */
    public function earnsCommission(): bool
    {
        return ! in_array($this->status->commissionStage(), [null, CommissionStage::NotEarned], true);
    }

    /** Null while an online payment is awaited: nothing is expected from it yet. */
    protected function commissionStage(): Attribute
    {
        return Attribute::get(fn (): ?CommissionStage => $this->status->commissionStage());
    }
}
