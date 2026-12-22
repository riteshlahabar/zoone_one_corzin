<?php

declare(strict_types=1);

namespace Modules\Seller\Review\Livewire;

use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\Review;
use App\Repositories\Contracts\ReviewRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Modules\Seller\Access\PanelGate;
use Modules\Seller\Shell\CurrentStore;

/**
 * The published reviews of the signed-in store — of the shop itself, its
 * products and its services — with the order or booking each came from. Read-only: publishing and hiding belong to the admin,
 * and a review waiting for the admin's check, or hidden, is not shown here.
 */
#[Layout('cuba.layouts.master')]
final class ReviewList extends DataTable
{
    protected function tableQuery(): Builder
    {
        return app(ReviewRepositoryContract::class)->publishedForSeller((int) app(CurrentStore::class)->orFail()->id);
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Customer reviews')
            ->columns([
                Column::text('subject_label', 'Type'),
                Column::text('item.name', 'Product or service')->clamp()->searchable(),
                Column::text('order.order_number', 'Order')->under('item.name', 'Order')->searchable(),
                Column::text('booking.reference', 'Booking')->under('item.name', 'Booking')->searchable(),
                Column::text('customer.name', 'Customer')->searchable(),
                Column::number('rating', 'Stars')->sortable(),
                Column::text('body', 'Review')->searchable(),
                Column::dateTime('created_at', 'Written')->sortable(),
            ])
            ->filters([
                Filter::select('subject', 'Review of', Review::SUBJECTS)->custom(),
                Filter::select('rating', 'Stars', [1 => '1 ★', 2 => '2 ★', 3 => '3 ★', 4 => '4 ★', 5 => '5 ★']),
                Filter::dateRange('created_at', 'Written'),
            ])
            ->rowActions([RowAction::view('Open order or booking')->visibleWhen(
                fn (Review $review): bool => app(PanelGate::class)->mayOpen($review->booking_id !== null ? 'seller.booking.show' : 'seller.order.show'),
            )])
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Item, order, booking, customer or text…')
            ->emptyMessage('No customer reviews here yet.')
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
        $review = $key === 'view' ? $this->tableQuery()->find($id) : null;

        if ($review?->booking_id !== null) {
            $this->redirectRoute('seller.booking.show', ['id' => $review->booking_id], navigate: true);
        } elseif ($review?->order_id !== null) {
            $this->redirectRoute('seller.order.show', ['id' => $review->order_id], navigate: true);
        }
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => 'Customer reviews',
            'breadcrumbs' => [['label' => 'Customer reviews']],
        ]);
    }
}
