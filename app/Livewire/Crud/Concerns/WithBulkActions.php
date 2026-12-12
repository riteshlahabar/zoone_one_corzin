<?php

declare(strict_types=1);

namespace App\Livewire\Crud\Concerns;

/**
 * Row selection for a list screen, built once here.
 *
 * The selection is a list of ids, never "everything matching the filter": an
 * admin must be able to see exactly what a bulk action is about to touch, and a
 * filter can change under them between ticking and applying.
 *
 * The screen supplies only handleBulkAction(); ticking, the select-all box, the
 * count and clearing are shared.
 */
trait WithBulkActions
{
    /** @var list<int|string> Ids ticked on screen. Strings, because they arrive from checkboxes. */
    public array $selected = [];

    /** Bound to the header checkbox, so it can be unticked as well as ticked. */
    public bool $selectPage = false;

    /**
     * Acts on the ticked rows. Abstract, unlike DataTable::handleRowAction():
     * every table has rows, but a screen only uses this trait because it has
     * bulk actions to decide, so an empty implementation would be a bug.
     *
     * @param  list<int>  $ids
     */
    abstract protected function handleBulkAction(string $key, array $ids): void;

    /** Ticks or unticks every row on the page currently shown. */
    public function updatedSelectPage(bool $value): void
    {
        $this->selected = $value ? $this->currentPageIds() : [];
    }

    /** A manual tick must not leave the header box claiming the page is fully selected. */
    public function updatedSelected(): void
    {
        $pageIds = $this->currentPageIds();

        $this->selectPage = $pageIds !== [] && array_diff($pageIds, $this->selectedIds()) === [];
    }

    public function clearSelection(): void
    {
        $this->selected = [];
        $this->selectPage = false;
    }

    public function bulkAction(string $key): void
    {
        if (! $this->tableConfig()->hasBulkAction($key)) {
            return;
        }

        $this->notice = null;
        $ids = $this->selectedIds();

        if ($ids === []) {
            session()->flash('error', 'Tick at least one row first.');
        } else {
            $this->handleBulkAction($key, $ids);
        }

        $this->showFlashOnTable();
    }

    public function selectedCount(): int
    {
        return count($this->selectedIds());
    }

    /** @return list<int> The ticked ids, as integers and without duplicates. */
    protected function selectedIds(): array
    {
        return array_values(array_unique(array_filter(array_map('intval', $this->selected))));
    }

    /** @return list<int> Ids on the page being shown, so select-all never reaches past it. */
    private function currentPageIds(): array
    {
        $config = $this->tableConfig();

        return $this->rows($config)->pluck('id')->map(fn ($id) => (int) $id)->all();
    }
}
