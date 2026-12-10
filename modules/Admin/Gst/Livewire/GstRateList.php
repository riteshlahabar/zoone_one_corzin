<?php

declare(strict_types=1);

namespace Modules\Admin\Gst\Livewire;

use App\Actions\Gst\DeleteGstRateAction;
use App\Actions\Gst\SaveGstRateAction;
use App\Exceptions\DeleteBlockedException;
use App\Livewire\Crud\Concerns\WithCrudImport;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\GstRate;
use App\Repositories\Contracts\GstRateRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/**
 * The GST slabs sellers pick from on each product. Prices are GST-inclusive;
 * the rate only decides how much of the price is GST on the invoice.
 */
#[Layout('cuba.layouts.master')]
class GstRateList extends DataTable
{
    use WithCrudImport;

    protected function tableQuery(): Builder
    {
        return app(GstRateRepositoryContract::class)->listQuery();
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('GST rates')
            ->columns([
                Column::text('name', 'Name')->sortable()->searchable(),
                Column::text('percent_label', 'Rate')->sortable('rate_bps'),
                Column::number('items_count', 'Products')->sortable(),
                Column::boolean('is_active', 'Active')->sortable(),
            ])
            ->filters([Filter::boolean('is_active', 'Active')])
            ->rowActions([
                RowAction::edit(),
                RowAction::delete()->confirm('Delete this GST rate?', 'A rate used by any product or category cannot be deleted. Switch it off instead.', 'Delete'),
            ])
            ->defaultSort('rate_bps', 'asc')
            ->searchPlaceholder('Rate name…')
            ->emptyMessage('No GST rates yet.')
            ->createButton('New GST rate', 'admin.gst.create')
            ->exportAs('gst-rates')
            ->importable(['name', 'percent', 'is_active'])
            ->importSample(
                ['name' => 'GST 5%', 'percent' => '5', 'is_active' => 'yes'],
                ['name' => 'GST 18%', 'percent' => '18', 'is_active' => 'yes'],
            )
            ->importNotes(['name' => 'A row whose name already exists updates that rate.']);
    }

    protected function handleRowAction(string $key, int $id): void
    {
        $rate = app(GstRateRepositoryContract::class)->find($id);

        if ($rate === null) {
            session()->flash('error', 'That GST rate no longer exists.');

            return;
        }

        if ($key === 'edit') {
            $this->redirectRoute('admin.gst.edit', ['id' => $rate->id], navigate: true);

            return;
        }

        try {
            app(DeleteGstRateAction::class)->handle($rate);
            session()->flash('success', "\"{$rate->name}\" was deleted.");
        } catch (DeleteBlockedException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    protected function importRules(): array
    {
        return GstRateRules::rules();
    }

    protected function importMessages(): array
    {
        return GstRateRules::messages();
    }

    /** A row whose name exists updates that rate. */
    protected function persistImportRows(array $rows): int
    {
        $save = app(SaveGstRateAction::class);

        foreach ($rows as $row) {
            $existing = GstRate::query()->where('name', trim((string) $row['name']))->first();
            $active = in_array(strtolower(trim((string) ($row['is_active'] ?? '1'))), ['1', 'yes', 'true'], true);
            $save->handle((string) $row['name'], (string) $row['percent'], $active, $existing);
        }

        return count($rows);
    }
}
