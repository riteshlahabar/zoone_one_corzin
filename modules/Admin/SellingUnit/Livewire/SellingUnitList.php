<?php

declare(strict_types=1);

namespace Modules\Admin\SellingUnit\Livewire;

use App\Actions\SellingUnit\DeleteSellingUnitAction;
use App\Actions\SellingUnit\SaveSellingUnitAction;
use App\Actions\SellingUnit\SetSellingUnitActiveAction;
use App\Enums\SellingUnitUse;
use App\Exceptions\DeleteBlockedException;
use App\Livewire\Crud\Concerns\WithCrudImport;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\SellingUnit;
use App\Repositories\Contracts\SellingUnitRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/** Marketplace Management → Selling Units: what sellers pick in Add item, after the quantity. */
#[Layout('cuba.layouts.master')]
final class SellingUnitList extends DataTable
{
    use WithCrudImport;

    protected function tableQuery(): Builder
    {
        return app(SellingUnitRepositoryContract::class)->listQuery();
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Selling units')
            ->columns([
                Column::text('name', 'Name')->sortable()->searchable(),
                Column::text('short_name', 'Short name')->sortable()->searchable(),
                Column::text('used_for', 'Used for')->sortable(),
                Column::number('items_count', 'Items using it')->sortable(),
                Column::boolean('is_active', 'Active')->sortable(),
            ])
            ->filters([
                Filter::select('used_for', 'Used for', SellingUnitUse::options()),
                Filter::boolean('is_active', 'Active'),
            ])
            ->rowActions([
                RowAction::edit(),
                RowAction::make('deactivate', 'Switch off')->icon('pause')->variant('danger')
                    ->visibleWhen(fn (SellingUnit $unit): bool => $unit->is_active),
                RowAction::make('activate', 'Switch on')->icon('play')->variant('success')
                    ->visibleWhen(fn (SellingUnit $unit): bool => ! $unit->is_active),
                RowAction::delete()->confirm('Delete this selling unit?', 'A unit that an item still uses cannot be deleted. Switch it off instead.', 'Delete'),
            ])
            ->defaultSort('name')
            ->searchPlaceholder('Name or short name…')
            ->emptyMessage('No selling units yet. Sellers need one to add an item.')
            ->createButton('New selling unit', 'admin.selling-unit.create')
            ->exportAs('selling-units')
            ->importable(['name', 'short_name', 'used_for', 'is_active'])
            ->importSample(
                ['name' => 'Kilogram', 'short_name' => 'kg', 'used_for' => 'Both', 'is_active' => 'yes'],
                ['name' => 'Plate', 'short_name' => 'plate', 'used_for' => 'Food', 'is_active' => 'yes'],
            )
            ->importNotes([
                'short_name' => 'Shown after the quantity, as in 1 kg. A row whose short name already exists updates that unit.',
                'used_for' => 'Products, Food or Both.',
                'is_active' => 'Blank leaves an existing unit as it is; a new one is active.',
            ]);
    }

    protected function handleRowAction(string $key, int $id): void
    {
        $unit = app(SellingUnitRepositoryContract::class)->find($id);

        if ($unit === null) {
            session()->flash('error', 'That selling unit no longer exists.');

            return;
        }

        match ($key) {
            'edit' => $this->redirectRoute('admin.selling-unit.edit', ['id' => $unit->id], navigate: true),
            'activate', 'deactivate' => $this->switchUnit($unit, $key === 'activate'),
            'delete' => $this->deleteUnit($unit),
            default => null,
        };
    }

    private function switchUnit(SellingUnit $unit, bool $active): void
    {
        app(SetSellingUnitActiveAction::class)->handle($unit, $active);
        session()->flash('success', "\"{$unit->name}\" is ".($active
            ? 'on: sellers can pick it.'
            : 'off: sellers cannot newly pick it. Items that use it keep it.'));
    }

    private function deleteUnit(SellingUnit $unit): void
    {
        try {
            app(DeleteSellingUnitAction::class)->handle($unit);
            session()->flash('success', "\"{$unit->name}\" was deleted.");
        } catch (DeleteBlockedException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    protected function importRules(): array
    {
        return SellingUnitRules::rules() + ['is_active' => ['nullable', 'in:0,1,yes,no,true,false,Yes,No,TRUE,FALSE']];
    }

    protected function importMessages(): array
    {
        return SellingUnitRules::messages() + ['is_active.in' => 'Active must be yes or no.'];
    }

    /** A row whose short name exists updates that unit. */
    protected function persistImportRows(array $rows): int
    {
        $save = app(SaveSellingUnitAction::class);

        foreach ($rows as $row) {
            $existing = app(SellingUnitRepositoryContract::class)->findByShortName((string) $row['short_name']);
            $active = strtolower(trim((string) ($row['is_active'] ?? '')));

            $save->handle(
                (string) $row['name'],
                (string) $row['short_name'],
                SellingUnitUse::fromInput((string) $row['used_for']),
                $active === '' ? ($existing?->is_active ?? true) : in_array($active, ['1', 'yes', 'true'], true),
                $existing,
            );
        }

        return count($rows);
    }
}
