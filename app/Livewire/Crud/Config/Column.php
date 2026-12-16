<?php

declare(strict_types=1);

namespace App\Livewire\Crud\Config;

use App\Support\IstDate;
use App\Support\Money;
use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * One table column. Built fluently by a screen config, never by hand in Blade.
 */
final class Column
{
    public bool $sortable = false;

    public bool $searchable = false;

    /** Column actually used in ORDER BY / WHERE when the key is a relation path. */
    public ?string $sortColumn = null;

    public string $align = 'start';

    public bool $visible = true;

    public bool $exportable = true;

    /** False for a column that only exists in the export file, never on screen. */
    public bool $listed = true;

    /** Key of the column whose cell this one shares on screen. */
    public ?string $under = null;

    /** Words put before a stacked value that does not explain itself. */
    public ?string $caption = null;

    /** At most two lines on screen, the whole text on hover. */
    public bool $clamped = false;

    /** Set by wordedBy(): the row's own words for this cell. */
    private ?Closure $words = null;

    /** Blade view for ColumnFormat::View. */
    public ?string $view = null;

    private function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly ColumnFormat $format,
    ) {}

    public static function make(string $key, string $label, ColumnFormat $format = ColumnFormat::Text): self
    {
        return new self($key, $label, $format);
    }

    public static function text(string $key, string $label): self
    {
        return new self($key, $label, ColumnFormat::Text);
    }

    public static function money(string $key, string $label): self
    {
        return (new self($key, $label, ColumnFormat::Money))->alignEnd();
    }

    public static function number(string $key, string $label): self
    {
        return (new self($key, $label, ColumnFormat::Number))->alignEnd();
    }

    public static function date(string $key, string $label): self
    {
        return new self($key, $label, ColumnFormat::Date);
    }

    public static function dateTime(string $key, string $label): self
    {
        return new self($key, $label, ColumnFormat::DateTime);
    }

    public static function boolean(string $key, string $label): self
    {
        return (new self($key, $label, ColumnFormat::Boolean))->alignCenter();
    }

    public static function badge(string $key, string $label): self
    {
        return new self($key, $label, ColumnFormat::Badge);
    }

    public static function view(string $key, string $label, string $view): self
    {
        $column = new self($key, $label, ColumnFormat::View);
        $column->view = $view;

        return $column;
    }

    public function sortable(?string $column = null): self
    {
        $this->sortable = true;
        $this->sortColumn = $column;

        return $this;
    }

    public function searchable(): self
    {
        $this->searchable = true;

        return $this;
    }

    /**
     * Searchable through a real column when the key is a computed attribute
     * the database cannot filter on. Does not make the column sortable.
     */
    public function searchableOn(string $column): self
    {
        $this->searchable = true;
        $this->sortColumn = $column;

        return $this;
    }

    public function alignEnd(): self
    {
        $this->align = 'end';

        return $this;
    }

    public function alignCenter(): self
    {
        $this->align = 'center';

        return $this;
    }

    public function hidden(): self
    {
        $this->visible = false;

        return $this;
    }

    /** In the CSV \/ Excel file only — not shown in the on-screen table. */
    public function exportOnly(): self
    {
        $this->listed = false;

        return $this;
    }

    /**
     * Shown as a small line under another column, so a wide list fits its card.
     * Sorting, searching and the export file treat it as a column of its own.
     */
    public function under(string $key, ?string $caption = null): self
    {
        $this->under = $key;
        $this->caption = $caption;

        return $this;
    }

    public function clamp(): self
    {
        $this->clamped = true;

        return $this;
    }

    /** Words that depend on more of the row than this one value, on screen and in the export. */
    public function wordedBy(Closure $words): self
    {
        $this->words = $words;

        return $this;
    }

    public function notExportable(): self
    {
        $this->exportable = false;

        return $this;
    }

    /** The real database column for sorting and searching. */
    public function databaseColumn(): string
    {
        return $this->sortColumn ?? $this->key;
    }

    /** Raw model value, following dotted relation paths. */
    public function valueFrom(Model $row): mixed
    {
        return data_get($row, $this->key);
    }

    /** Whether a stacked line has anything to say; a view decides for itself. */
    public function hasValue(Model $row): bool
    {
        return $this->format === ColumnFormat::View || filled($this->valueFrom($row));
    }

    /**
     * Display string for this cell. Exports call the same method, so a screen
     * can never drift between what it shows and what it writes to a file.
     */
    public function display(Model $row): string
    {
        $value = $this->valueFrom($row);

        if ($value === null || $value === '') {
            return '—';
        }

        if ($this->words !== null) {
            return (string) ($this->words)($row);
        }

        return match ($this->format) {
            ColumnFormat::Money => Money::fromPaise((int) $value)->format(),
            ColumnFormat::Date => IstDate::date($value),
            ColumnFormat::DateTime => IstDate::dateTime($value),
            ColumnFormat::Boolean => $value ? 'Yes' : 'No',
            ColumnFormat::Badge => $this->enumLabel($value),
            ColumnFormat::Number => number_format((float) $value),
            // An enum-cast attribute on a plain column reaches here. It has no
            // __toString, so casting it would be a 500 on any screen that
            // listed one as text rather than as a badge.
            default => $this->enumLabel($value),
        };
    }

    /** Cuba badge class for a Badge column, read from the enum itself. */
    public function badgeColour(Model $row): string
    {
        $value = $this->valueFrom($row);

        return is_object($value) && method_exists($value, 'colour')
            ? (string) $value->colour()
            : 'light';
    }

    /**
     * Display text for a value that may be an enum. Prefers the enum's own
     * label(), as every enum in app/Enums carries one, and falls back to the
     * backing value so a label-less enum still renders something.
     */
    private function enumLabel(mixed $value): string
    {
        if (is_object($value) && method_exists($value, 'label')) {
            return (string) $value->label();
        }

        return is_object($value) && property_exists($value, 'value')
            ? (string) $value->value
            : (string) $value;
    }
}
