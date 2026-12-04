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
