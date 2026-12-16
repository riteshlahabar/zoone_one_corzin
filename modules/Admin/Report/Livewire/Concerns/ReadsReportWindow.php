<?php

declare(strict_types=1);

namespace Modules\Admin\Report\Livewire\Concerns;

use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * The date window and vertical a report table was filtered to. Both filters
 * are ->custom(): they shape the aggregates built in tableQuery(), so the kit
 * must not also apply them as a plain where.
 */
trait ReadsReportWindow
{
    /** The filter key holding the date range. */
    protected function windowKey(): string
    {
        return 'delivered';
    }

    protected function from(): ?CarbonImmutable
    {
        return IstDate::tryParse($this->windowDates()['from'] ?? null);
    }

    /** Inclusive, so a one-day window holds that whole Indian day. */
    protected function to(): ?CarbonImmutable
    {
        return IstDate::tryParse($this->windowDates()['to'] ?? null, endOfDay: true);
    }

    /** @return array<mixed> As it came in the address: a bad date reads as no date. */
    private function windowDates(): array
    {
        $dates = $this->filters[$this->windowKey()] ?? [];

        return is_array($dates) ? $dates : [];
    }

    /** The business type (product, food, service) the report is narrowed to. */
    protected function verticalId(): ?string
    {
        $value = (string) ($this->filters['business_type'] ?? '');

        return in_array($value, ['product', 'food', 'service'], true) ? $value : null;
    }

    protected function windowLabel(): string
    {
        $from = $this->from();
        $to = $this->to();

        return match (true) {
            $from !== null && $to !== null => IstDate::date($from).' to '.IstDate::date($to),
            $from !== null => 'from '.IstDate::date($from),
            $to !== null => 'up to '.IstDate::date($to),
            default => 'all time',
        };
    }

    /** Window and vertical are applied inside tableQuery(). */
    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        //
    }
}
