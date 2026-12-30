<?php

declare(strict_types=1);

namespace Modules\Seller\Pump\Livewire\Concerns;

use App\Actions\Pump\DeletePumpDetailAction;
use App\Actions\Pump\SetPumpDetailActiveAction;
use App\Enums\PumpDetail;
use App\Exceptions\PumpRefusedException;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Pump\PumpInput;
use App\Repositories\Contracts\PumpDetailRepositoryContract;
use App\Support\LikePattern;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Seller\Shell\Concerns\StaysOnItsStore;

/** One of the four lists of the open petrol pump: its rows, the Active switch, Edit and Delete. */
trait ListsPumpDetails
{
    use OpensPumpStore, StaysOnItsStore;

    abstract protected function detail(): PumpDetail;

    /** The list's own route; its form is `<route>.create` and `<route>.edit`. */
    abstract protected function listRoute(): string;

    /** @return array<string, array<int|string, string>> column => the words of its stored values, for the search */
    abstract protected function wordedColumns(): array;

    protected function tableQuery(): Builder
    {
        return app(PumpDetailRepositoryContract::class)->rows($this->detail(), $this->owner());
    }

    /** The Active switch in the row. */
    public function setActive(int $id, bool $active, SetPumpDetailActiveAction $set): void
    {
        try {
            $row = $set->handle($this->detail(), $this->owner(), $id, $active);
        } catch (PumpRefusedException $e) {
            $this->notice = ['variant' => 'danger', 'text' => $e->getMessage()];

            return;
        }

        $this->notice = ['variant' => 'success', 'text' => "\"{$row->title()}\" is ".($active
            ? 'Active: customers see it.'
            : 'Inactive: customers do not see it.')];
    }

    protected function handleRowAction(string $key, int $id): void
    {
        $row = app(PumpDetailRepositoryContract::class)->find($this->detail(), $this->owner(), $id) ?? abort(404);

        match ($key) {
            'edit' => $this->redirectRoute($this->listRoute().'.edit', ['id' => $row->getKey()], navigate: true),
            'delete' => $this->deleteRow($row),
            default => null,
        };
    }

    private function deleteRow(Model $row): void
    {
        try {
            app(DeletePumpDetailAction::class)->handle($this->detail(), $this->owner(), (int) $row->getKey());
            session()->flash('success', "\"{$row->title()}\" was deleted.");
        } catch (PumpRefusedException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    /** The stored values are not the words on screen, so the words are searched here. */
    protected function applySearch(Builder $query, TableConfig $config): void
    {
        $term = trim($this->search);

        if ($term === '') {
            return;
        }

        $worded = $this->wordedColumns();
        $typed = array_diff(array_map(fn (Column $c): string => $c->databaseColumn(), $config->searchableColumns()), array_keys($worded));

        $query->where(function (Builder $any) use ($worded, $typed, $term): void {
            foreach ($worded as $column => $options) {
                $any->orWhereIn($column, PumpInput::matching($options, $term));
            }

            foreach ($typed as $column) {
                $any->orWhere($column, 'like', LikePattern::contains($term));
            }
        });
    }

    /** @return list<Column> the switch on screen, and its word in the export */
    private function statusColumns(): array
    {
        return [
            Column::view('active_switch', 'Status', 'seller-pump::active-cell')->sortable('is_active')->notExportable(),
            Column::text('is_active', 'Status')->exportOnly()->wordedBy(fn (Model $row): string => $row->is_active ? 'Active' : 'Inactive'),
        ];
    }

    /** @return list<RowAction> */
    private function rowButtons(string $advice): array
    {
        return [
            RowAction::edit(),
            RowAction::delete()->confirm("Delete this {$this->detail()->noun()}?", $advice, 'Delete'),
        ];
    }

    private function titled(string $title): View
    {
        return parent::render()->layoutData(['pageTitle' => $title, 'breadcrumbs' => [['label' => 'Petrol Pump'], ['label' => $title]]]);
    }
}
