{{-- The About tab of `/stores/{id}`. Expects: $store, $takesOrders, $delivers --}}
<div class="tabcontent">
    <div class="sectiontitle">
        <div>
            <h3>About this business</h3>
            <p>What {{ \App\Support\BusinessName::current() }} holds on record for this store.</p>
        </div>
    </div>
    {{-- The store's own formatted text. Unescaped only because html() has just cleaned it. --}}
    @php($about = \App\Support\StoreDescription::html($store->description))
    @if ($about !== '')
        <div class="abouttext">{!! $about !!}</div>
    @endif
    <div class="aboutgrid">
        <div class="aboutbox">
            <b>Business category</b>
            <span>{{ $store->category?->name }}</span>
        </div>
        @if ($takesOrders)
            <div class="aboutbox">
                <b>How you get your order</b>
                <span>{{ $store->delivery_type->customerLabel() }}</span>
            </div>
        @endif
        <div class="aboutbox">
            <b>{{ $delivers ? 'Delivery area' : ($store->businessType() === \App\Enums\BusinessType::Lodging ? 'Booking area' : 'Service area') }}</b>
            <span>{{ app(\App\Support\CoverageSummary::class)->for($store) }}</span>
        </div>
        <div class="aboutbox">
            <b>On {{ \App\Support\BusinessName::current() }} since</b>
            <span>{{ \App\Support\IstDate::date($store->approved_at) ?: 'Recently approved' }}</span>
        </div>
    </div>
</div>
