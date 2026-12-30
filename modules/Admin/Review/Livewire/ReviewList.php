<?php

declare(strict_types=1);

namespace Modules\Admin\Review\Livewire;

use App\Enums\ReviewStatus;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\Review;
use App\Repositories\Contracts\ReviewRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/**
 * Every customer review. 4★ and up are already live; 1–3★ wait here as
 * "Awaiting check" until an admin publishes or hides them (decided
 * 09-12-2026). Deciding happens on the detail screen.
 *
 * No import, on purpose: a review typed into a spreadsheet is a review no
 * customer wrote — exactly what consumer rules call a fake review.
 */
#[Layout('cuba.layouts.master')]
class ReviewList extends DataTable
{
    public function mount(): void
    {
        // Open on the queue that needs a decision.
        $this->filters += $this->openingFilters();

        parent::mount();
    }

    protected function openingFilters(): array
    {
        return ['status' => ReviewStatus::Pending->value];
    }

    protected function tableQuery(): Builder
    {
        return app(ReviewRepositoryContract::class)->moderationQuery();
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Customer reviews')
            ->columns([
                Column::text('seller.store_name', 'Store')->clamp()->searchable(),
                Column::text('place.name', 'Nearby place')->under('seller.store_name', 'Nearby place')->searchable(),
                Column::text('subject_label', 'Type'),
                Column::text('item.name', 'Product or service')->clamp()->searchable(),
                Column::text('order.order_number', 'Order')->under('item.name', 'Order')->searchable(),
                Column::text('booking.reference', 'Booking')->under('item.name', 'Booking')->searchable(),
                Column::text('customer.name', 'Customer')->searchable(),
                Column::number('rating', 'Stars')->sortable(),
                Column::text('body', 'Review')->searchable(),
                Column::badge('status', 'Status')->sortable(),
                Column::dateTime('created_at', 'Written')->sortable(),
                Column::text('moderatedBy.name', 'Decided by')->exportOnly(),
            ])
            ->filters([
                Filter::select('status', 'Status', ReviewStatus::options()),
                Filter::select('subject', 'Review of', Review::SUBJECTS)->custom(),
                Filter::select('rating', 'Stars', [1 => '1 ★', 2 => '2 ★', 3 => '3 ★', 4 => '4 ★', 5 => '5 ★']),
                Filter::select('seller_id', 'Store', app(SellerRepositoryContract::class)->sellerOptions()),
                Filter::dateRange('created_at', 'Written'),
            ])
            ->rowActions([RowAction::view('Open')])
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Store, item, order, booking, customer or text…')
            ->emptyMessage('No review is waiting for a check.')
            ->exportAs('customer-reviews');
    }

    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        if ($key === 'subject') {
            $query->about((string) $value);
        }
    }

    protected function handleRowAction(string $key, int $id): void
    {
        if ($key === 'view') {
            $this->redirectRoute('admin.review.show', ['id' => $id], navigate: true);
        }
    }
}
