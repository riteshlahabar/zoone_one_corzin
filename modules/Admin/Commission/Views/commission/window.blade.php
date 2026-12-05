{{-- Field::view('window', …) on CommissionSlabForm.

     Informational, not a refusal: a shared slab is picked by the vertical's
     default_commission_slab_id, never by date, so an overlap cannot misprice an
     order — it can only mislead the next operator who reads the list.

     The date inputs bind deferred, so the button is what syncs them and
     re-renders. $refresh needs no method on the component. --}}
@php
    $overlaps = $this->overlaps();
@endphp
<div class="d-flex flex-column gap-2">
    <button type="button" class="btn btn-outline-secondary btn-sm align-self-start" wire:click="$refresh"
        wire:loading.attr="disabled">
        <span wire:loading.remove wire:target="$refresh">Check this window</span>
        <span wire:loading wire:target="$refresh">Checking…</span>
    </button>

    @if ($overlaps->isEmpty())
        <small class="form-text f-light mb-0">
            No other live slab covers these dates on this vertical.
        </small>
    @else
        <div class="alert alert-warning dark mb-0" role="status">
            <p class="mb-1 f-w-600">
                {{ $overlaps->count() }}
                {{ Str::plural('slab', $overlaps->count()) }}
                already {{ $overlaps->count() === 1 ? 'covers' : 'cover' }} part of this window:
            </p>
            <ul class="mb-1 ps-3">
                @foreach ($overlaps as $clash)
                    <li>
                        <a href="{{ route('admin.commission.edit', ['id' => $clash->id]) }}" wire:navigate>
                            {{ $clash->name }}
                        </a>
                        — {{ $clash->ratePercent() }},
                        {{ \App\Support\IstDate::date($clash->effective_from) }}
                        to {{ \App\Support\IstDate::date($clash->effective_to) ?: 'no end date' }}
                    </li>
                @endforeach
            </ul>
            <small class="d-block">
                This is allowed. A vertical charges whichever slab it defaults to, so
                overlapping windows do not change what an order is charged — close the
                outgoing one if you want the list to read plainly.
            </small>
        </div>
    @endif
</div>
