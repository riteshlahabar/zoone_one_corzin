<?php

declare(strict_types=1);

namespace Modules\Seller\Booking\Livewire;

use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\EnquiryRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Modules\Seller\Shell\CurrentStore;

/** Customers' questions about this store's services, open ones first. */
#[Layout('cuba.layouts.master')]
final class EnquiryInbox extends DataTable
{
    public const TABS = ['open' => 'Waiting for a reply', 'answered' => 'Answered', 'all' => 'All'];

    public function mount(): void
    {
        parent::mount();
        $this->filters['tab'] ??= 'open';
    }

    protected function tableQuery(): Builder
    {
        $tab = (string) ($this->filters['tab'] ?? 'open');

        return app(EnquiryRepositoryContract::class)->inboxQuery(
            (int) app(CurrentStore::class)->orFail()->id,
            array_key_exists($tab, self::TABS) ? $tab : 'open',
        )->reorder();
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Enquiries')
            ->columns([
                Column::text('customer.name', 'Customer')->searchable(),
                Column::text('item.name', 'Service')->searchable(),
                Column::text('message', 'Question')->searchable(),
                Column::dateTime('created_at', 'Asked')->sortable(),
                Column::dateTime('replied_at', 'Replied')->sortable(),
            ])
            ->filters([Filter::select('tab', 'Show', self::TABS)->custom()])
            ->rowActions([RowAction::view('Reply')])
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Customer, service or question…')
            ->emptyMessage('No enquiries here.')
            ->exportAs('enquiries');
    }

    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void {}

    protected function handleRowAction(string $key, int $id): void
    {
        if ($key === 'view') {
            $this->redirectRoute('seller.enquiry.show', ['id' => $id], navigate: true);
        }
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => 'Enquiries',
            'breadcrumbs' => [['label' => 'Bookings', 'route' => 'seller.booking.index'], ['label' => 'Enquiries']],
        ]);
    }
}
