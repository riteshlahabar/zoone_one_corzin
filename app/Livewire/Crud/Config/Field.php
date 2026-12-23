<?php

declare(strict_types=1);

namespace App\Livewire\Crud\Config;

use App\Livewire\Crud\Config\Concerns\HasSearchableOptions;

/**
 * One form field. `required` drives the red asterisk in Blade, so the marker
 * and the validation rule can never drift apart.
 */
final class Field
{
    use HasSearchableOptions;

    public bool $required = false;

    public ?string $hint = null;

    public ?string $placeholder = null;

    /** @var array<int|string, string> */
    public array $options = [];

    /** Bootstrap grid width out of 12. */
    public int $width = 6;

    public ?string $prefix = null;

    public ?string $suffix = null;

    public ?string $view = null;

    public bool $disabled = false;

    /** step attribute for a number or money input, so decimals are typeable. */
    public ?string $step = null;

    /** Rows for a textarea or a rich text box. */
    public int $rows = 3;

    /** wire:ignore wrapper, for a field driven by a jQuery widget. */
    public bool $wireIgnore = false;

    /** Sends each change to the server at once, for a field that shows or hides others. */
    public bool $live = false;

    /** A file field whose image already exists: its button reads "Replace", not "Upload". */
    public bool $hasImage = false;

    /** @var list<string> Error keys of the inputs a view field draws itself, as prefixes. */
    public array $errorPrefixes = [];

    /** @var array{view: string, data: array<string, mixed>}|null A view drawn under the input. */
    public ?array $below = null;

    private function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly FieldType $type,
    ) {}

    public static function make(string $key, string $label, FieldType $type = FieldType::Text): self
    {
        return new self($key, $label, $type);
    }

    public static function text(string $key, string $label): self
    {
        return new self($key, $label, FieldType::Text);
    }

    public static function email(string $key, string $label): self
    {
        return new self($key, $label, FieldType::Email);
    }

    /** Write-only: blankForm() leaves it empty and no screen fills it back in. */
    public static function password(string $key, string $label): self
    {
        return new self($key, $label, FieldType::Password);
    }

    public static function number(string $key, string $label): self
    {
        return new self($key, $label, FieldType::Number);
    }

    /** Typed in rupees; the screen converts to paise through Money. */
    public static function money(string $key, string $label): self
    {
        $field = new self($key, $label, FieldType::Money);
        $field->prefix = "\u{20B9}";
        $field->placeholder = '0.00';
        $field->step = '0.01';

        return $field;
    }

    /** @param  array<int|string, string>  $options */
    public static function select(string $key, string $label, array $options): self
    {
        $field = new self($key, $label, FieldType::Select);
        $field->options = $options;

        return $field;
    }

    /** @param  array<int|string, string>  $options */
    public static function multiSelect(string $key, string $label, array $options): self
    {
        $field = new self($key, $label, FieldType::MultiSelect);
        $field->options = $options;
        $field->width = 12;

        return $field;
    }

    public static function textarea(string $key, string $label): self
    {
        $field = new self($key, $label, FieldType::Textarea);
        $field->width = 12;

        return $field;
    }

    /**
     * A text box with bold, italic, underline, heading and list buttons. The
     * value is HTML from the browser: clean it with HtmlSanitizer on save.
     */
    public static function richText(string $key, string $label): self
    {
        $field = new self($key, $label, FieldType::RichText);
        $field->width = 12;

        return $field;
    }

    public static function checkbox(string $key, string $label): self
    {
        return new self($key, $label, FieldType::Checkbox);
    }

    public static function date(string $key, string $label): self
    {
        return new self($key, $label, FieldType::Date);
    }

    public static function time(string $key, string $label): self
    {
        return new self($key, $label, FieldType::Time);
    }

    /** Date and time in IST; the value is Y-m-d\TH:i (IstDate::forInput(..., true)). */
    public static function dateTime(string $key, string $label): self
    {
        return new self($key, $label, FieldType::DateTime);
    }

    public static function colour(string $key, string $label): self
    {
        return new self($key, $label, FieldType::Colour);
    }

    public static function file(string $key, string $label): self
    {
        return new self($key, $label, FieldType::File);
    }

    public static function view(string $key, string $label, string $view): self
    {
        $field = new self($key, $label, FieldType::View);
        $field->view = $view;
        $field->width = 12;

        return $field;
    }

    public function required(bool $required = true): self
    {
        $this->required = $required;

        return $this;
    }

    public function hint(string $hint): self
    {
        $this->hint = $hint;

        return $this;
    }

    /** @param  array<string, mixed>  $data  A view under the input, such as the "You will receive" line under a price. */
    public function below(string $view, array $data = []): self
    {
        $this->below = ['view' => $view, 'data' => $data];

        return $this;
    }

    public function placeholder(string $placeholder): self
    {
        $this->placeholder = $placeholder;

        return $this;
    }

    public function width(int $width): self
    {
        $this->width = max(1, min(12, $width));

        return $this;
    }

    public function fullWidth(): self
    {
        return $this->width(12);
    }

    public function suffix(string $suffix): self
    {
        $this->suffix = $suffix;

        return $this;
    }

    public function step(string $step): self
    {
        $this->step = $step;

        return $this;
    }

    public function rows(int $rows): self
    {
        $this->rows = $rows;

        return $this;
    }

    public function disabled(bool $disabled = true): self
    {
        $this->disabled = $disabled;

        return $this;
    }

    public function hasImage(bool $hasImage = true): self
    {
        $this->hasImage = $hasImage;

        return $this;
    }

    public function live(): self
    {
        $this->live = true;

        return $this;
    }

    /** For a view field with inputs of its own, so the first invalid one can be scrolled to. */
    public function errorPrefixes(string ...$prefixes): self
    {
        $this->errorPrefixes = array_values($prefixes);

        return $this;
    }

    public function wireIgnore(): self
    {
        $this->wireIgnore = true;

        return $this;
    }

    /** Livewire property path this field binds to. */
    public function wireModel(): string
    {
        return "form.{$this->key}";
    }
}
