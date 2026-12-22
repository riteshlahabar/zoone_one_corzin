{{-- Closed dates save on their own. Expects $closures, $today. --}}
<div class="card">
    <div class="card-header pb-0">
        <h5 class="mb-1">Closed dates</h5>
        <p class="f-light mb-0">No table bookings on these dates, whatever their slots. Your shop's own <a href="{{ route('seller.store.timings') }}" wire:navigate>holidays</a> are always closed.</p>
    </div>
    <div class="card-body">
        <form class="mb-3" wire:submit="addClosedDate" novalidate>
            <div class="mb-2" data-crud-field="closedOn">
                <label class="form-label" for="closedOn">Date <span class="text-danger" aria-hidden="true">*</span></label>
                <input id="closedOn" type="date" min="{{ $today }}" class="form-control @error('closedOn') is-invalid @enderror" wire:model="closedOn">
                @error('closedOn')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="mb-2" data-crud-field="closedNote">
                <label class="form-label" for="closedNote">Note</label>
                <input id="closedNote" type="text" maxlength="100" placeholder="Private party" class="form-control @error('closedNote') is-invalid @enderror" wire:model="closedNote">
                @error('closedNote')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="addClosedDate">Add date</button>
        </form>
        <ul class="list-group">
            @forelse ($closures as $closure)
                <li class="list-group-item d-flex justify-content-between align-items-center gap-2" wire:key="closure-{{ $closure->id }}">
                    <span class="text-break">{{ \App\Support\IstDate::date($closure->closed_on) }}@if ($closure->note)<span class="f-light f-12 d-block">{{ $closure->note }}</span>@endif</span>
                    <button type="button" class="btn btn-sm btn-outline-danger" wire:click="removeClosedDate({{ $closure->id }})" wire:confirm="Take table bookings on this date again?">Remove</button>
                </li>
            @empty
                <li class="list-group-item f-light">No closed dates.</li>
            @endforelse
        </ul>
    </div>
</div>
