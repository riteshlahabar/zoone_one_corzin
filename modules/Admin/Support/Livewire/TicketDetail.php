<?php

declare(strict_types=1);

namespace Modules\Admin\Support\Livewire;

use App\Actions\Support\SupportTicketAction;
use App\Models\SupportTicket;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Requirement 10.4: admin reads, replies to and closes a ticket. */
#[Layout('cuba.layouts.master')]
class TicketDetail extends Component
{
    #[Locked]
    public int $ticketId;

    public string $reply = '';

    public function mount(int $id): void
    {
        abort_if(SupportTicket::query()->find($id) === null, 404);
        $this->ticketId = $id;
    }

    public function sendReply(): void
    {
        $this->validate(['reply' => ['required', 'string', 'max:5000']], ['reply.required' => 'Write a reply first.']);
        app(SupportTicketAction::class)->reply($this->ticket(), auth()->user(), $this->reply, true);
        $this->reset('reply');
        session()->flash('success', 'Reply sent.');
        $this->redirectRoute('admin.support.show', ['id' => $this->ticketId], navigate: true);
    }

    public function closeTicket(): void
    {
        app(SupportTicketAction::class)->close($this->ticket());
        session()->flash('success', 'Ticket closed.');
        $this->redirectRoute('admin.support.show', ['id' => $this->ticketId], navigate: true);
    }

    public function render(): View
    {
        $ticket = $this->ticket()->load(['messages.user:id,name', 'user:id,name,email,phone', 'seller:id,store_name']);

        return view('admin::support.detail', ['ticket' => $ticket])->layoutData([
            'pageTitle' => 'Ticket '.$ticket->reference,
            'breadcrumbs' => [['label' => 'Support tickets', 'route' => 'admin.support.index'], ['label' => $ticket->reference]],
        ]);
    }

    private function ticket(): SupportTicket
    {
        return SupportTicket::query()->findOrFail($this->ticketId);
    }
}
