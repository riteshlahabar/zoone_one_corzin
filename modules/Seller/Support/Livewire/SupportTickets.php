<?php

declare(strict_types=1);

namespace Modules\Seller\Support\Livewire;

use App\Livewire\Support\TicketDesk;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Modules\Seller\Shell\CurrentStore;

/** Requirement 10.2: sellers raise support tickets (about the store chosen, if any). */
#[Layout('cuba.layouts.master')]
final class SupportTickets extends TicketDesk
{
    protected function raisedAs(): string
    {
        return 'seller';
    }

    protected function sellerId(): ?int
    {
        $store = app(CurrentStore::class)->get();

        return $store === null ? null : (int) $store->id;
    }

    public function render(): View
    {
        return view('seller-support::tickets', $this->data())->layoutData([
            'pageTitle' => 'Support',
            'breadcrumbs' => [['label' => 'Account'], ['label' => 'Support']],
        ]);
    }
}
