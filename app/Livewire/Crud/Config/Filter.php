<?php

declare(strict_types=1);

namespace App\Livewire\Crud\Config;

use App\Livewire\Crud\Config\Concerns\HasSearchableOptions;
use App\Support\IstDate;
use App\Support\LikePattern;
use Illuminate\Database\Eloquent\Builder;

/**
 * One filter control above the table. A filter either names a column and
 * compares it, or supplies its own closure-free apply strategy via a callback
 * resolved on the screen (see DataTable::applyCustomFilter).
 */
final class Filter
{
    use HasSearchableOptions;

    public string $placeholder = 'All';

    /** @var array<int|string, string> */
    public array $options = [];

    /** Column compared when applying; defaults to the filter key. */
    public ?string $column = null;

    /** Screens with non-trivial filtering handle this key themselves. */
    public bool $custom = false;

    private function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly FilterType $type,
    ) {}

    /** @param  array<int|string, string>  $options */
    public static function select(string $key, string $label, array $options): self
    {
        $filter = new self($key, $label, FilterType::Select);
        $filter->options = $options;

        return $filter;
    }

    public static function boolean(string $key, string $label): self
    {
        $filter = new self($key, $label, FilterType::Select);
        $filter->options = ['1' => 'Yes', '0' => 'No'];

        return $filter;
    }

    /** Two date inputs, matched against a timestamp column in IST. */
    public static function dateRange(string $key, string $label): self
    {
        return new self($key, $label, FilterType::DateRange);
    }

    public static function text(string $key, string $label): self
    {
        return new self($key, $label, FilterType::Text);
    }

    public function on(string $column): self
    {
        $this->column = $column;

        return $this;
    }

    public function placeholder(string $placeholder): self
    {
        $this->placeholder = $placeholder;

        return $this;
    }

    public function custom(): self
    {
        $this->custom = true;

        return $this;
    }

    public function databaseColumn(): string
    {
        return $this->column ?? $this->key;
    }

    /** Only a date range is a list; every other control sends one value. */
    public function accepts(mixed $value): bool
    {
        return $this->type === FilterType::DateRange ? is_array($value) : is_scalar($value);
    }

    /** Applies the standard comparison. Custom filters never reach here. */
    public function apply(Builder $query, mixed $value): void
    {
        $column = $this->databaseColumn();

        match ($this->type) {
            FilterType::Select => $query->where($column, $value),
            FilterType::Text => $query->where($column, 'like', LikePattern::contains((string) $value)),
            FilterType::DateRange => $this->applyDateRange($query, $column, $value),
        };
    }

    /**
     * Filters are in the address, so $value can be anything. What is not a date
     * is ignored, as the blank date box beside it says.
     */
    private function applyDateRange(Builder $query, string $column, mixed $value): void
    {
        $value = is_array($value) ? $value : [];
        $from = IstDate::tryParse($value['from'] ?? null);
        $to = IstDate::tryParse($value['to'] ?? null, endOfDay: true);

        if ($from !== null) {
            $query->where($column, '>=', $from);
        }

        if ($to !== null) {
            $query->where($column, '<=', $to);
        }
    }
}
