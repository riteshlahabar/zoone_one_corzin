{{-- Requirement 10.2: the seller's support tickets. --}}
@php use App\Support\IstDate; @endphp
<div class="container-fluid">
    @if ($ticket)
        <div class="card" data-ticket>
            <div class="card-header d-flex justify-content-between align-items-center">
                <div><h5 class="mb-0">{{ $ticket->subject }}</h5><p class="f-light mb-0">{{ $ticket->reference }} · <span data-ticket-status>{{ $ticket->statusLabel() }}</span></p></div>
                <button type="button" class="btn btn-light btn-sm" wire:click="back">All tickets</button>
            </div>
            <div class="card-body">
                @foreach ($ticket->messages as $m)
                    <div class="border rounded p-2 mb-2 {{ $m->from_admin ? 'bg-light' : '' }}">
                        <small class="f-light">{{ $m->from_admin ? 'ZooneOne support' : 'You' }} · {{ IstDate::dateTime($m->created_at) }}</small>
                        <p class="mb-0" style="white-space:pre-line">{{ $m->body }}</p>
                    </div>
                @endforeach
                @unless ($ticket->isClosed())
                    <form wire:submit="sendReply" novalidate>
                        <textarea id="reply" class="form-control @error('reply') is-invalid @enderror" rows="3" wire:model="reply"></textarea>
                        @error('reply') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        <button type="submit" class="btn btn-primary btn-sm mt-2">Send reply</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm mt-2" wire:click="closeTicket">Close ticket</button>
                    </form>
                @endunless
            </div>
        </div>
    @else
        <div class="row g-3">
            <div class="col-xl-5">
                <div class="card">
                    <div class="card-header"><h5 class="mb-0">Raise a ticket</h5></div>
                    <div class="card-body">
                        <form wire:submit="open" novalidate>
                            <label class="form-label" for="subject">Subject <span class="text-danger">*</span></label>
                            <input id="subject" type="text" class="form-control @error('subject') is-invalid @enderror" wire:model="subject">
                            @error('subject') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            <label class="form-label mt-2" for="body">Details <span class="text-danger">*</span></label>
                            <textarea id="body" rows="4" class="form-control @error('body') is-invalid @enderror" wire:model="body"></textarea>
                            @error('body') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            <button type="submit" class="btn btn-primary btn-sm mt-2">Raise ticket</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-xl-7">
                <div class="card" data-ticket-list>
                    <div class="card-header"><h5 class="mb-0">Your tickets</h5></div>
                    <div class="card-body table-responsive">
                        <table class="table table-sm mb-0">
                            <thead><tr><th>Ticket</th><th>Subject</th><th>Status</th><th>Updated</th></tr></thead>
                            <tbody>
                                @forelse ($tickets as $t)
                                    <tr><td><a href="#" wire:click.prevent="$set('ticketId', {{ $t->id }})">{{ $t->reference }}</a></td><td>{{ $t->subject }}</td><td>{{ $t->statusLabel() }}</td><td>{{ IstDate::dateTime($t->updated_at) }}</td></tr>
                                @empty
                                    <tr><td colspan="4" class="f-light">No tickets yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
