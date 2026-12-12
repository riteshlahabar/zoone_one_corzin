<?php

declare(strict_types=1);

namespace App\Livewire\Crud\Config;

/**
 * One button in a row's action column. Destructive actions ask first, through
 * the shared confirm modal rather than a JavaScript confirm() dialog.
 */
final class RowAction
{
    public string $icon = 'edit';

    public string $variant = 'light';

    public bool $confirm = false;

    public string $confirmTitle = 'Are you sure?';

    public string $confirmMessage = 'This cannot be undone.';

    public string $confirmButton = 'Confirm';

    private function __construct(
        public readonly string $key,
        public readonly string $label,
    ) {}

    /** @var (\Closure(mixed): bool)|null Shown only for rows this returns true for. */
    public ?\Closure $visibleWhen = null;

    /** Show this action only on rows it applies to, such as one account status (point 61). */
    public function visibleWhen(\Closure $test): self
    {
        $this->visibleWhen = $test;

        return $this;
    }

    public function visibleFor(mixed $row): bool
    {
        return $this->visibleWhen === null || (bool) ($this->visibleWhen)($row);
    }

    public static function make(string $key, string $label): self
    {
        return new self($key, $label);
    }

    public static function edit(string $label = 'Edit'): self
    {
        $action = new self('edit', $label);
        $action->icon = 'edit-2';
        $action->variant = 'primary';

        return $action;
    }

    public static function view(string $label = 'View'): self
    {
        $action = new self('view', $label);
        $action->icon = 'eye';
        $action->variant = 'info';

        return $action;
    }

    public static function delete(string $label = 'Delete'): self
    {
        $action = new self('delete', $label);
        $action->icon = 'trash-2';
        $action->variant = 'danger';
        $action->confirm = true;
        $action->confirmTitle = 'Delete this record?';
        $action->confirmMessage = 'Deletion is blocked while anything still references it.';
        $action->confirmButton = 'Delete';

        return $action;
    }

    /**
     * A feather name mapped to its Font Awesome 6 equivalent. Call sites name
     * icons in feather, the way the bulk bar does, but the row action column
     * draws in Cuba's own table idiom, which is Font Awesome. The map lives
     * here so no call site has to know which font a surface happens to use.
     */
    private const FONT_AWESOME = [
        'edit' => 'fa-pen-to-square',
        'edit-2' => 'fa-pen-to-square',
        'eye' => 'fa-eye',
        'trash' => 'fa-trash-can',
        'trash-2' => 'fa-trash-can',
        'map-pin' => 'fa-location-dot',
        'percent' => 'fa-percent',
        'package' => 'fa-box',
        'check' => 'fa-check',
        'x' => 'fa-xmark',
        'pause' => 'fa-circle-pause',
        'play' => 'fa-circle-play',
    ];

    public function fontAwesomeIcon(): string
    {
        return self::FONT_AWESOME[$this->icon] ?? 'fa-gear';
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

    public function confirm(string $title, string $message, string $button = 'Confirm'): self
    {
        $this->confirm = true;
        $this->confirmTitle = $title;
        $this->confirmMessage = $message;
        $this->confirmButton = $button;

        return $this;
    }
}
