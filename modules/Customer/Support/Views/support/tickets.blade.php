{{-- Requirement 10.1: the customer's support tickets. --}}
@php use App\Support\IstDate; @endphp
<main id="support">
    <div class="wrap" style="padding-bottom:64px">
        <div class="breadcrumb">
            <a href="{{ route('customer.home') }}">Home</a> &nbsp;/&nbsp;
            <a href="{{ route('customer.account.help') }}">Help &amp; Support</a> &nbsp;/&nbsp; <b>My tickets</b>
        </div>
        <h1 style="margin:0 0 6px">Help &amp; support</h1>
        <p class="sub">Raise a ticket and {{ \App\Support\BusinessName::current() }} replies here.</p>
        @if (session('success')) <div class="panel" role="status" style="padding:12px;margin:12px 0">{{ session('success') }}</div> @endif

        @if ($ticket)
            <div class="panel" style="padding:18px;margin-top:12px" data-ticket>
                <button type="button" class="btn light" wire:click="back">&larr; All tickets</button>
                <h2 style="margin:12px 0 4px">{{ $ticket->subject }}</h2>
                <p class="sub">{{ $ticket->reference }} · <b data-ticket-status>{{ $ticket->statusLabel() }}</b></p>
                @foreach ($ticket->messages as $m)
                    <div style="border:1px solid #eee;border-radius:10px;padding:10px;margin:8px 0;{{ $m->from_admin ? 'background:#f5f3ff' : '' }}">
                        <small class="sub">{{ $m->from_admin ? \App\Support\BusinessName::current().' support' : 'You' }} · {{ IstDate::dateTime($m->created_at) }}</small>
                        <p style="margin:4px 0 0;white-space:pre-line">{{ $m->body }}</p>
                    </div>
                @endforeach
                @unless ($ticket->isClosed())
                    <form wire:submit="sendReply" novalidate>
                        <textarea class="field" rows="3" style="width:100%" wire:model="reply" placeholder="Write a reply" id="reply"></textarea>
                        @error('reply') <p class="field-error">{{ $message }}</p> @enderror
                        <button type="submit" class="btn primary">Send reply</button>
                        <button type="button" class="btn light" wire:click="closeTicket">Close ticket</button>
                    </form>
                @endunless
            </div>
        @else
            <div class="panel" style="padding:18px;margin-top:12px">
                <h2>Raise a ticket</h2>
                <form wire:submit="open" novalidate>
                    <div class="field">
                        <label for="subject">Subject <span class="req">*</span></label>
                        <input id="subject" type="text" wire:model="subject">
                        @error('subject') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="field">
                        <label for="body">What happened? <span class="req">*</span></label>
                        <textarea id="body" rows="4" wire:model="body" placeholder="Order number, what went wrong, what you need"></textarea>
                        @error('body') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="btn primary">Raise ticket</button>
                </form>
            </div>
            <div class="panel" style="padding:18px;margin-top:12px" data-ticket-list>
                <h2>Your tickets</h2>
                @forelse ($tickets as $t)
                    <p style="margin:8px 0"><a href="#" wire:click.prevent="$set('ticketId', {{ $t->id }})">{{ $t->reference }} — {{ $t->subject }}</a> · <b>{{ $t->statusLabel() }}</b> · <small class="sub">{{ IstDate::dateTime($t->updated_at) }}</small></p>
                @empty
                    <p class="sub">No tickets yet.</p>
                @endforelse
            </div>
        @endif
    </div>
</main>
