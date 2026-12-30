<?php

declare(strict_types=1);

namespace Modules\Seller\Booking\Livewire;

use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\EnquiryRepositoryContract;
use App\Support\SellerItemKinds;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Modules\Seller\Booking\Support\EnquiryWords;
use Modules\Seller\Shell\CurrentStore;

/** Customers' questions to this store, open ones first. What a row says is EnquiryWords'. */
#[Layout('cuba.layouts.master')]
final class EnquiryInbox extends DataTable
{
    /** "All" is the filter's own blank option. */
    public const TABS = ['open' => 'Waiting for a reply', 'answered' => 'Answered'];

    public function mount(): void
    {
        parent::mount();
        $this->filters['tab'] = $this->tab($this->filters['tab'] ?? 'open');
    }

    protected function openingFilters(): array
    {
        return ['tab' => 'open'];
    }

    /** One of TABS, or blank for all of them — "all" in an old bookmark included. */
    private function tab(mixed $value): string
    {
        return is_string($value) && array_key_exists($value, self::TABS) ? $value : '';
    }

    protected function tableQuery(): Builder
    {
        return app(EnquiryRepositoryContract::class)->inboxQuery(
            (int) app(CurrentStore::class)->orFail()->id,
            $this->tab($this->filters['tab'] ?? '') ?: 'all',
        );
    }

    protected function tableConfig(): TableConfig
    {
        $words = $this->words();

        return TableConfig::make('Enquiries')
            ->columns([
                Column::text('customer.name', 'Customer')->searchable(),
                ...$words->columns,
                Column::dateTime('created_at', 'Asked')->sortable(),
                Column::dateTime('replied_at', 'Replied')->sortable(),
            ])
            ->filters([Filter::select('tab', 'Show', self::TABS)->custom()])
            ->rowActions([RowAction::view('Reply')])
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder($words->searchPlaceholder)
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
            'breadcrumbs' => [...$this->words()->breadcrumbs, ['label' => 'Enquiries']],
        ]);
    }

    private function words(): EnquiryWords
    {
        return EnquiryWords::for(SellerItemKinds::type(app(CurrentStore::class)->orFail()));
    }
}
