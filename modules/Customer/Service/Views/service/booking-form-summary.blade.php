{{-- "Your booking summary" on step 1. Expects: $service, $package, $bundle, $atCustomer, $chosen --}}
@php($visitFee = $bundle->visitFee(\App\Enums\ServiceLocation::AtCustomer))
<div class="summary-top"><div class="summary-icon">&#9636;</div><div><strong>Your booking summary</strong><small>Review before you continue</small></div></div>
@if ($bundle->hasSeveral())
    @foreach ($bundle->services as $bundled)
        <div class="summary-row"><span>{{ $bundled->service->name }} &middot; {{ $bundled->package->name }}<br>{{ $bundled->duration()->label() }}</span><b>{{ $bundled->price()->format() }}</b></div>
    @endforeach
@else
    <div class="summary-row"><span>Selected service</span><b>{{ $service->name }}</b></div>
    <div class="summary-row"><span>Package</span><b>{{ $package->name }}</b></div>
@endif
<div class="summary-row"><span>Provider</span><b>{{ $service->seller->store_name }}</b></div>
<div class="summary-row"><span>Service location</span><b>{{ $atCustomer ? ($chosen?->city ?? 'Choose an address') : 'At the provider' }}</b></div>
<div class="summary-row"><span>{{ $bundle->hasSeveral() ? 'Total time' : 'Estimated duration' }}</span><b>{{ $bundle->duration()->label() }}</b></div>
<div class="rule"></div>
<div class="total"><span>{{ $bundle->hasSeveral() ? 'Price of '.count($bundle->services).' services' : 'Package price' }}</span><strong>{{ $service->isQuotationOnly() ? 'On quotation' : $bundle->price()->format() }}</strong></div>
<div class="note">{{ $atCustomer && ! $visitFee->isZero() ? 'A visit fee of '.$visitFee->format().' is added '.($bundle->hasSeveral() ? 'once for the whole visit. ' : 'for a home visit. ') : '' }}You pay the provider after the service.</div>
