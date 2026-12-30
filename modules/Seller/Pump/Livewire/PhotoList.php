<?php

declare(strict_types=1);

namespace Modules\Seller\Pump\Livewire;

use App\Enums\PumpDetail;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;

/**
 * Petrol Pump → Photos: shown to customers after the store's cover. A file
 * cannot carry pictures, so this list alone has no import or export.
 */
#[Layout('cuba.layouts.master')]
final class PhotoList extends DataTable
{
    use Concerns\ListsPumpDetails;

    protected function detail(): PumpDetail
    {
        return PumpDetail::Photo;
    }

    protected function listRoute(): string
    {
        return 'seller.pump.photos';
    }

    protected function wordedColumns(): array
    {
        return [];
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Photos')
            ->columns([
                Column::view('path', 'Photo', 'seller-pump::photo-cell'),
                Column::dateTime('created_at', 'Added')->sortable(),
                ...$this->statusColumns(),
            ])
            ->filters([Filter::select('is_active', 'Status', ['1' => 'Active', '0' => 'Inactive'])])
            ->rowActions($this->rowButtons('Its picture is deleted. Switch it to Inactive instead to keep it.'))
            ->defaultSort('id', 'asc')
            ->emptyMessage('No photos yet. Your cover image is on the Storefront page; add more photos of the pump here.')
            ->createButton('Add photo', 'seller.pump.photos.create');
    }

    public function render(): View
    {
        return $this->titled('Photos');
    }
}
