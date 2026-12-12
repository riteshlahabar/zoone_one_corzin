@php use App\Support\IstDate; @endphp
<div class="container-fluid">
    <div class="card" data-ticket>
        <div class="card-header d-flex justify-content-between">
            <div>
                <h5 class="mb-0">{{ $ticket->subject }}</h5>
                <p class="f-light mb-0">{{ $ticket->reference }} · {{ ucfirst($ticket->raised_as) }} {{ $ticket->user->name }} ({{ $ticket->user->email }}){{ $ticket->seller ? ' · '.$ticket->seller->store_name : '' }}</p>
            </div>
            <span class="badge badge-light-primary" data-ticket-status>{{ $ticket->statusLabel() }}</span>
        </div>
        <div class="card-body">
            @foreach ($ticket->messages as $m)
                <div class="border rounded p-2 mb-2 {{ $m->from_admin ? 'bg-light' : '' }}">
                    <small class="f-light">{{ $m->from_admin ? 'ZooneOne ('.$m->user->name.')' : $m->user->name }} · {{ IstDate::dateTime($m->created_at) }}</small>
                    <p class="mb-0" style="white-space:pre-line">{{ $m->body }}</p>
                </div>
            @endforeach
            <form wire:submit="sendReply" novalidate>
                <textarea id="reply" class="form-control @error('reply') is-invalid @enderror" rows="3" wire:model="reply"></textarea>
                @error('reply') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                <button type="submit" class="btn btn-primary btn-sm mt-2">Send reply</button>
                @unless ($ticket->isClosed())
                    <button type="button" class="btn btn-outline-secondary btn-sm mt-2" wire:click="closeTicket">Close ticket</button>
                @endunless
            </form>
        </div>
    </div>
</div>
