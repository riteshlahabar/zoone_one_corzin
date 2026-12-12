<?php

declare(strict_types=1);

namespace App\Livewire\Support;

use App\Actions\Support\SupportTicketAction;
use App\Models\SupportTicket;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Requirements 10.1–10.2: the customer's or seller's own support tickets —
 * a list, a form to raise one, and a thread to read and reply to. Panels
 * extend it with their own layout and view; every lookup is scoped to the
 * signed-in user.
 */
abstract class TicketDesk extends Component
{
    #[Url(as: 'ticket')]
    public ?int $ticketId = null;

    public string $subject = '';

    public string $body = '';

    public string $reply = '';

    abstract protected function raisedAs(): string;

    protected function sellerId(): ?int
    {
        return null;
    }

    public function open(): void
    {
        $this->validate(
            ['subject' => ['required', 'string', 'min:5', 'max:150'], 'body' => ['required', 'string', 'min:10', 'max:5000']],
            ['subject.required' => 'Enter a subject.', 'subject.min' => 'Use at least 5 characters for the subject.', 'body.required' => 'Describe the problem.', 'body.min' => 'Describe the problem in at least 10 characters.', 'subject.max' => 'Keep the subject under 150 characters.', 'body.max' => 'Keep the message under 5000 characters.'],
        );

        $ticket = app(SupportTicketAction::class)->open(Auth::user(), $this->raisedAs(), $this->sellerId(), $this->subject, $this->body);
        $this->reset('subject', 'body');
        $this->ticketId = (int) $ticket->id;
        session()->flash('success', "Ticket {$ticket->reference} raised. ZooneOne will reply here.");
    }

    public function sendReply(): void
    {
        $this->validate(['reply' => ['required', 'string', 'max:5000']], ['reply.required' => 'Write a message first.']);

        try {
            app(SupportTicketAction::class)->reply($this->ticket(), Auth::user(), $this->reply, false);
            $this->reset('reply');
        } catch (InvalidArgumentException $e) {
            $this->addError('reply', $e->getMessage());
        }
    }

    public function closeTicket(): void
    {
        app(SupportTicketAction::class)->close($this->ticket());
    }

    public function back(): void
    {
        $this->ticketId = null;
    }

    protected function ownTickets(): Builder
    {
        return SupportTicket::query()->where('user_id', (int) Auth::id())->where('raised_as', $this->raisedAs());
    }

    protected function ticket(): SupportTicket
    {
        return $this->ownTickets()->with('messages')->findOrFail((int) $this->ticketId);
    }

    /** @return array<string, mixed> */
    protected function data(): array
    {
        return [
            'tickets' => $this->ownTickets()->latest('updated_at')->limit(50)->get(),
            'ticket' => $this->ticketId === null ? null : $this->ticket(),
        ];
    }
}
