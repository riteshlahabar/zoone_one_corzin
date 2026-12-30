{{-- One trader of the list. Send Enquiry only for a seller's store; a place the admin added has Call and WhatsApp.
     Expects: $card (TraderCard) --}}
@php
    $trader = $card->trader;
    $page = route($trader->isStore() ? 'customer.trader' : 'customer.trader.listed', ['id' => $trader->id()]);
@endphp
<article class="supplier" wire:key="{{ $trader->key() }}">
    <div class="supplier-photo"><img src="{{ $trader->smallImageUrl() }}" alt="" loading="lazy"></div>
    <div class="supplier-body">
        <div class="supplier-name">
            <h3>{{ $trader->name() }}</h3>
            @if ($trader->isStore())<span class="verified">&#10003; VERIFIED</span>@endif
        </div>
        <div class="supplier-meta">
            @if ($trader->marketOrCity() !== null)<span>&#8982; {{ $trader->marketOrCity() }}</span>@endif
            @if ($trader->detail?->yearsLabel() !== null)<span>&#9719; {{ $trader->detail->yearsLabel() }} in business</span>@endif
            @unless ($card->rating->isUnrated())<span>&#9733; {{ $card->rating->stars() }} ({{ $card->rating->count }})</span>@endunless
        </div>
        @if ($trader->description() !== null)
            <p class="supplier-desc">@include('customer::market-yard.description', ['text' => $trader->description(), 'short' => true])</p>
        @endif
        @if ($card->products !== [])
            <div class="tags">@foreach ($card->products as $product)<span class="tag">{{ $product }}</span>@endforeach</div>
        @endif
    </div>
    <div class="supplier-side">
        <div class="rating">@if ($card->rating->isUnrated()) New @else &#9733; {{ $card->rating->label() }} @endif</div>
        @if ($trader->detail?->minimumOrder() !== null)<div class="moq">Minimum order<b>{{ $trader->detail->minimumOrder() }}</b></div>@endif
        @if ($trader->isStore())
            <button type="button" class="contact" wire:click="openEnquiry({{ $trader->id() }})" wire:loading.attr="disabled">Send Enquiry</button>
        @else
            @if ($trader->tel() !== null)<a class="contact" href="{{ $trader->tel() }}">&#9742; Call</a>@endif
            @if ($trader->whatsapp() !== null)<a class="contact" href="{{ $trader->whatsapp() }}" target="_blank" rel="noopener">WhatsApp &#8599;</a>@endif
        @endif
        <a class="profile" href="{{ $page }}" wire:navigate>View Profile</a>
    </div>
</article>
