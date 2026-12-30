{{-- The contact card of a trader. Each way to reach it only when there is one; the enquiry only for a seller's store.
     Expects: $trader, $isStore, $hours (?TradingHours), $myEnquiry --}}
<aside class="card side-card">
    <h3>Contact supplier</h3>
    <p class="hint">Connect directly to discuss today's stock, rates and bulk order requirements.</p>
    @if ($isStore)
        <button type="button" class="contact-action orange" wire:click="openEnquiry({{ $trader->id() }})" wire:loading.attr="disabled">Send Bulk Enquiry</button>
    @endif
    @if ($trader->whatsapp() !== null)
        <a class="contact-action purple" href="{{ $trader->whatsapp() }}" target="_blank" rel="noopener">WhatsApp Supplier &#8599;</a>
    @endif
    @if ($trader->tel() !== null)
        <a class="contact-action white" href="{{ $trader->tel() }}">&#9742; Call Supplier</a>
    @endif
    @include('customer::enquiry.mine')
    <div class="divider"></div>
    <div class="contact-line"><span class="ico" aria-hidden="true">&#128205;</span><div><b>Business address</b><small>{{ $trader->address() }}</small></div></div>
    @if ($trader->phone() !== null)
        <div class="contact-line"><span class="ico" aria-hidden="true">&#9742;</span><div><b>Phone number</b><small>{{ $trader->phone() }}</small></div></div>
    @endif
    @if ($hours !== null)
        <div class="contact-line">
            <span class="ico" aria-hidden="true">&#9719;</span>
            <div><b>Business hours</b>@foreach ($trader->hoursLines() as $line)<small>{{ $line }}</small>@endforeach</div>
        </div>
    @endif
</aside>
