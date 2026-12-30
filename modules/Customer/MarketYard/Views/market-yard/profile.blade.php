{{--
    `/market-yard/{id}` and `/market-yard/listed/{id}` — one trader, from the
    trader profile design.

    The <main> of the design only; the shell owns the chrome. What the trader
    did not fill in is left out. Page CSS is in market-yard.profile-styles,
    scoped to #traderProfile.

    Expects: $trader (TraderProfile), $rating (SellerRating), $productCount, $products (paginator),
    $myEnquiry, and SendsStoreEnquiry's $enquiryStore, $enquiryProducts
--}}
@php
    $detail = $trader->detail;
    $isStore = $trader->isStore();
    $dealsIn = $trader->dealsIn();
    $supplies = $trader->supplies();
    $hours = $trader->hours();
    $stats = array_filter([
        'In business' => $detail?->yearsLabel(),
        'Products listed' => $productCount > 0 ? (string) $productCount : null,
        'Buyer rating' => $rating->isUnrated() ? null : $rating->stars().' / 5',
        'Minimum order' => $detail?->minimumOrder(),
    ], filled(...));
    $facts = array_filter([
        ['&#127978;', 'Business type', $detail?->supplier_type->label()],
        ['&#128205;', 'Market location', $detail?->market_name],
        ['&#128338;', 'Business hours', $hours === null ? null : 'Today: '.$hours->todayLabel()],
    ], fn (array $fact): bool => filled($fact[2]));
@endphp
<main id="traderProfile" class="wrap">
    <div class="breadcrumb">
        <a href="{{ route('customer.home') }}" wire:navigate>Home</a> &nbsp;&rsaquo;&nbsp;
        <a href="{{ route('customer.places') }}" wire:navigate>Nearby Places</a> &nbsp;&rsaquo;&nbsp;
        <a href="{{ route('customer.traders') }}" wire:navigate>Traders &amp; Suppliers</a> &nbsp;&rsaquo;&nbsp;
        <b>{{ $trader->name() }}</b>
    </div>

    <section class="profile-hero">
        <div class="profile-top">
            <div class="brand-image"><img src="{{ $trader->brandImageUrl() }}" alt=""></div>
            <div class="profile-info">
                <div class="profile-label">TRADER &amp; WHOLESALE SUPPLIER</div>
                <h1>{{ $trader->name() }}</h1>
                <div class="profile-meta">
                    @if ($isStore)<span class="verified">&#10003; VERIFIED BUSINESS</span>@endif
                    @if ($trader->location() !== '')<span>&#8982; {{ $trader->location() }}</span>@endif
                    @unless ($rating->isUnrated())
                        <span>&#9733; {{ $rating->stars() }} ({{ $rating->count }} buyer {{ \Illuminate\Support\Str::plural('review', $rating->count) }})</span>
                    @endunless
                </div>
                <div class="hero-actions">
                    @if ($isStore)
                        <button type="button" class="btn-orange" wire:click="openEnquiry({{ $trader->id() }})" wire:loading.attr="disabled">Send Bulk Enquiry</button>
                    @endif
                    @if ($trader->tel() !== null)
                        <a class="btn-light" href="{{ $trader->tel() }}">&#9742; Call Supplier</a>
                    @endif
                    <livewire:customer.engagement.favourite-entry-button :entry-id="$trader->id()" :is-place="! $isStore"
                        label="Save Supplier" saved-label="Saved" class="btn-light" :key="'save-'.$trader->key()" />
                </div>
            </div>
        </div>
        @if ($stats !== [])
            <div class="profile-stats">
                @foreach ($stats as $label => $value)
                    <div class="stat"><b>{{ $value }}</b><small>{{ $label }}</small></div>
                @endforeach
            </div>
        @endif
    </section>

    <section class="section about-section">
        <div class="main-grid">
            <div>
                <div class="card">
                    <div class="eyebrow">ABOUT THE SUPPLIER</div>
                    <h2>{{ $trader->name() }}</h2>
                    @if ($trader->description() !== null)
                        <div class="about abouttext">@include('customer::market-yard.description', ['text' => $trader->description(), 'short' => false])</div>
                    @endif
                    @if ($facts !== [])
                        <div class="quick-info">
                            @foreach ($facts as [$icon, $label, $value])
                                <div class="info"><span class="ico" aria-hidden="true">{!! $icon !!}</span><div><b>{{ $label }}</b><small>{{ $value }}</small></div></div>
                            @endforeach
                        </div>
                    @endif
                    @if ($dealsIn !== [] || $supplies !== [])
                        <div class="source-highlights">
                            <div class="source-highlights-head">
                                <div><span class="eyebrow">BUY WITH CONFIDENCE</span><h3>What you can source here</h3></div>
                                <span class="source-note">Direct supplier connection</span>
                            </div>
                            <div class="highlight-grid">
                                @if ($dealsIn !== [])
                                    <div class="highlight"><span class="highlight-icon" aria-hidden="true">&#129388;</span><div><b>Deals in</b><small>{{ implode(', ', $dealsIn) }}</small></div></div>
                                @endif
                                <div class="highlight"><span class="highlight-icon" aria-hidden="true">&#9878;&#65039;</span><div><b>Bulk quantity enquiries</b><small>Share your required quantity and grade</small></div></div>
                                <div class="highlight"><span class="highlight-icon" aria-hidden="true">&#129309;</span><div><b>Direct negotiation</b><small>Discuss rates, packing and terms</small></div></div>
                            </div>
                            @if ($supplies !== [])
                                <div class="supply-tags">@foreach ($supplies as $buyer)<span>{{ $buyer }}</span>@endforeach</div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
            @include('customer::market-yard.contact')
        </div>
    </section>

    @if ($productCount > 0)
        @include('customer::market-yard.products')
    @endif

    @include('customer::market-yard.tabs')

    @include('customer::enquiry.window')
</main>

@include('customer::engagement.open-reviews-styles')
@include('customer::market-yard.profile-styles')
