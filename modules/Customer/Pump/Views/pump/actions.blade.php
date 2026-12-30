{{-- "Visit this fuel station": directions, call, enquiry (a store) or WhatsApp (an admin's place), save and share.
     Expects: $pump; for a store $myEnquiry --}}
@php
    [$open, $note, $tel, $whatsapp] = [$pump->isOpenNow(), $pump->openNote(), $pump->tel(), $pump->whatsapp()];
@endphp
<aside class="action-card">
    <h3>Visit this fuel station</h3>
    <p class="muted">Quick actions and essential information for your next fuel stop.</p>
    @if ($open !== null)
        <div @class(['status', 'shut' => ! $open])><i></i> {{ $open ? 'Open now' : 'Closed now' }} <span>{{ $note }}</span></div>
    @endif
    <a class="action primary" target="_blank" rel="noopener noreferrer" href="{{ $pump->directionsUrl() }}">Get Directions &#8599;</a>
    @if ($tel !== null)
        <a class="action secondary" href="{{ $tel }}">Call this station</a>
    @endif
    @if ($pump->isStore)
        <button type="button" class="action outline" wire:click="openEnquiry({{ $pump->id }})" wire:loading.attr="disabled">Contact / Enquire</button>
        @include('customer::enquiry.mine')
    @elseif ($whatsapp !== null)
        <a class="action outline" target="_blank" rel="noopener noreferrer" href="{{ $whatsapp }}">WhatsApp</a>
    @endif
    <div class="contact-row">
        <livewire:customer.engagement.favourite-entry-button :entry-id="$pump->id" :is-place="! $pump->isStore" label="Save" saved-label="Saved" class="save" :key="'favourite-'.$pump->key()" />
        <button type="button" x-data data-title="{{ $pump->name }}"
            x-on:click="navigator.share ? navigator.share({ title: $el.dataset.title, url: location.href }).catch(() => {}) : navigator.clipboard.writeText(location.href).then(() => notify('Link copied.'))">&#8599; Share</button>
    </div>
    <p class="muted centred">Fuel prices and facility status should be confirmed with the station before visiting.</p>
</aside>
