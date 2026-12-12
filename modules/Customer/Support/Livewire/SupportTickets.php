<?php

declare(strict_types=1);

namespace Modules\Customer\Support\Livewire;

use App\Livewire\Support\TicketDesk;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

/** Requirement 10.1: customers raise support tickets. */
#[Layout('customer::layouts.app')]
#[Title('Support — ZOONE ONE')]
final class SupportTickets extends TicketDesk
{
    protected function raisedAs(): string
    {
        return 'customer';
    }

    public function render(): View
    {
        return view('customer::support.tickets', $this->data());
    }
}
