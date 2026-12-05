<?php

declare(strict_types=1);

namespace App\Livewire\Crud\Config;

/**
 * One button in the bulk bar, acting on the rows the user ticked.
 *
 * Separate from RowAction because the two carry different arguments — a row
 * action knows one id, a bulk action knows a list — and because a bulk action
 * may ask for a value before it runs (a percentage, for instance) rather than
 * firing straight away.
 */
final class BulkAction
{
    public string $icon = 'check-square';

    public string $variant = 'light';

    public bool $confirm = false;

    public string $confirmTitle = 'Apply to the selected rows?';

    public string $confirmMessage = 'This affects every row you have ticked.';

    public string $confirmButton = 'Apply';

    private function __construct(
        public readonly string $key,
        public readonly string $label,
    ) {}

    public static function make(string $key, string $label): self
    {
        return new self($key, $label);
    }

    public function icon(string $icon): self
    {
        $this->icon = $icon;

        return $this;
    }

    public function variant(string $variant): self
    {
        $this->variant = $variant;

        return $this;
    }

    public function confirm(string $title, string $message, string $button = 'Apply'): self
    {
        $this->confirm = true;
        $this->confirmTitle = $title;
        $this->confirmMessage = $message;
        $this->confirmButton = $button;

        return $this;
    }
}
