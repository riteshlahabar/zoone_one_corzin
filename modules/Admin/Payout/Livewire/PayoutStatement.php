<?php

declare(strict_types=1);

namespace Modules\Admin\Payout\Livewire;

use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\Payout;
use App\Repositories\Contracts\PayoutRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/**
 * Menu 8 — one settlement: its figures, every order inside it, and the one
 * decision left on it.
 *
 * A DataTable rather than a plain component, because the statement *is* the
 * line list — and that gives it the kit's pagination and its CSV / XLSX / XLS
 * export for free, which is the file a store is sent when it asks what it was
 * paid for.
 *
 * Marking it paid lives in ConfirmsTheTransfer. It is the only decision here,
 * and MarkPayoutPaidAction is the only writer of payouts.status anywhere.
 */
#[Layout('cuba.layouts.master')]
class PayoutStatement extends DataTable
{
    use Concerns\ConfirmsTheTransfer;

    public int $payoutId = 0;

    /**
     * The id is optional only so this stays a legal override of the kit's own
     * mount(): PHP refuses a child that adds a *required* parameter, and
     * DataTable::mount() seeds the sort column and page size every screen
     * needs. The route always supplies it, so a null id is a 404 like any
     * settlement that is not there.
     */
    public function mount(?int $id = null): void
    {
        $this->payoutId = (int) $id;

        abort_if($id === null || $this->payout() === null, 404);

        parent::mount();
    }

    protected function tableQuery(): Builder
    {
        return app(PayoutRepositoryContract::class)->lineQuery($this->payoutId);
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Settlement statement')
            ->columns([
                Column::text('order.order_number', 'Order'),
                Column::text('booking.reference', 'Booking'),
                Column::dateTime('order.delivered_at', 'Delivered'),
                Column::money('gross_paise', 'Sale'),
                Column::money('commission_paise', 'Commission'),
                Column::money('net_paise', 'To the store'),
            ])
            // The order they were delivered in, which is the order the store's
            // own earnings statement lists them in.
            ->defaultSort('id', 'asc')
            ->perPage(25)
            ->emptyMessage('This settlement has no orders or bookings. Please contact support.')
            ->exportAs('settlement-'.$this->payoutId);
    }

    /**
     * The statement's own header and transfer panel, with the kit's table page
     * included underneath it. The screen writes no table markup — it only adds
     * what a line list cannot say: who is owed, how much, and whether it has
     * been sent.
     */
    public function render(): View
    {
        $payout = $this->payoutOrFail();
        $config = $this->tableConfig();

        return view('admin::payout.statement', [
            'payout' => $payout,
            'transferBlocked' => $this->transferBlocked($payout),
            'config' => $config,
            'rows' => $this->rows($config),
        ])->layoutData([
            'pageTitle' => "Settlement #{$payout->id}",
            'breadcrumbs' => [
                ['label' => 'Settlements', 'route' => 'admin.payout.index'],
                ['label' => "#{$payout->id}"],
            ],
        ]);
    }

    public function payoutOrFail(): Payout
    {
        $payout = $this->payout();

        abort_if($payout === null, 404);

        return $payout;
    }

    private function payout(): ?Payout
    {
        return app(PayoutRepositoryContract::class)->findForStatement($this->payoutId);
    }
}
