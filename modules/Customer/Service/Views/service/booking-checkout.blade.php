{{--
    `/book/{id}/review` — step 4. Content is the <main> of
    `zoone_one_service_booking_checkout.html`, scoped to #bookingCheckout.
    The provider's coupon box is booking-coupon. Wallet, platform fee, UPI and
    card are left out until those exist.
    Payment: online now (requirement 7.1) or pay after the service.
--}}
@php
    $money = static fn (int $p): string => \App\Support\Money::fromPaise($p)->format();
    $ist = $startsAt->setTimezone(\App\Support\IstDate::TIMEZONE);
    $atCustomer = $location === \App\Enums\ServiceLocation::AtCustomer;
@endphp
<main id="bookingCheckout" class="wrap">
    <div class="breadcrumb">
        <a href="{{ route('customer.services') }}" wire:navigate>Services</a> &nbsp; / &nbsp;
        <a href="{{ route('customer.services.show', ['id' => $service->id]) }}" wire:navigate>{{ $service->name }}</a> &nbsp; / &nbsp;
        <b>Review &amp; checkout</b>
    </div>

    @php($heroPhoto = \App\Support\ItemPhotoUrl::cssUrl($service->image_path))
    <section class="hero" @if ($heroPhoto) style="--hero-photo: {{ $heroPhoto }}" @endif>
        <div>
            <div class="eyebrow">STEP 04 &middot; REVIEW &amp; CONFIRM</div>
            <h1>Almost there</h1>
            <p>Check the details, then send your booking to {{ $service->seller->store_name }}.</p>
        </div>
    </section>

    @include('customer::service.steps', ['active' => 4])

    <div class="layout">
        <section>
            @include('customer::service.booking-services-problem')
            <div class="panel">
                <div class="panel-head"><div><h2>Service details</h2><p class="sub">{{ $bundle->hasSeveral() ? 'The '.count($bundle->services).' services you have selected, done one after another' : 'The service you have selected' }}</p></div>
                    <a class="edit" href="{{ route('customer.book', ['id' => $service->id]) }}" wire:navigate>Edit details</a></div>
                @foreach ($bundle->services as $i => $bundled)
                    <div class="service">
                        <img src="{{ \App\Support\ItemPhotoUrl::small($bundled->service->image_path) ?? asset('assets/customer/placeholder.svg') }}" alt="{{ $bundled->service->name }}">
                        <div><strong>{{ $bundled->service->name }} &middot; {{ $bundled->package->name }}</strong>
                            <small>{{ $bundled->service->category?->name }}{{ $answers[$i] !== [] ? ' · '.implode(' · ', $answers[$i]) : '' }} &middot; {{ $location->label() }}</small>
                            <span class="tag">{{ mb_strtoupper($bundled->duration()->label()) }}</span></div>
                    </div>
                @endforeach
            </div>

            <div class="panel">
                <div class="panel-head"><div><h2>Your selected professional</h2><p class="sub">Your service will be done by this provider</p></div></div>
                <div class="provider">
                    <span class="monogram">{{ mb_substr($service->seller->store_name, 0, 1) }}</span>
                    <div><strong>{{ $service->seller->store_name }}</strong><small>&#9733; {{ $rating->label() }} &middot; Verified professional</small></div>
                    <span class="verified">&check; VERIFIED</span>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head"><div><h2>Schedule &amp; service address</h2><p class="sub">When and where your service will happen</p></div>
                    <a class="edit" href="{{ route('customer.book.time', ['id' => $service->id]) }}" wire:navigate>Edit</a></div>
                <div class="detailgrid">
                    <div class="detail"><span class="detail-icon">&#9638;</span><div><strong>DATE &amp; TIME</strong>
                        <small>{{ $ist->format('l') }}, {{ \App\Support\IstDate::date($ist) }}<br>{{ \App\Support\IstDate::time($ist) }} &ndash; {{ \App\Support\IstDate::time($ist->addMinutes($bundle->maxMinutes())) }} (at most)</small></div></div>
                    <div class="detail"><span class="detail-icon">&#8982;</span><div><strong>{{ $atCustomer ? 'SERVICE ADDRESS' : 'PROVIDER ADDRESS' }}</strong>
                        <small>{{ $atCustomer ? $address?->summary() : \App\Support\StoreAddress::line($service->seller) }}</small></div></div>
                </div>
                <div data-field="slot">@error('slot') <span class="field-error">{{ $message }}</span> @enderror</div>
                <div data-field="address">@error('address') <span class="field-error">{{ $message }}</span> @enderror</div>
            </div>

            <div class="panel">
                <div class="panel-head"><div><h2>Payment method</h2><p class="sub">How you will pay</p></div></div>
                {{-- Requirement 7.1: pay online now, or pay the provider after the service. --}}
                <div class="payment-options" data-booking-payment>
                    @if ($canPayOnline)
                        <label class="pay {{ $payOnline ? 'selected' : '' }}"><input type="radio" name="payOnline" wire:model.live="payOnline" value="1" data-pay="online"><span><strong>Pay online now{{ $simulated ? ' (test mode)' : '' }}</strong><small>UPI, cards or net banking, on the next step</small></span></label>
                    @endif
                    <label class="pay {{ ! ($payOnline && $canPayOnline) ? 'selected' : '' }}"><input type="radio" name="payOnline" wire:model.live="payOnline" value="0" data-pay="cash"><span><strong>Pay after service</strong><small>Pay the provider when the job is done</small></span></label>
                </div>
            </div>
            @foreach (['package', 'location', 'answers'] as $field)
                @error($field) <div data-field="{{ $field }}"><span class="field-error">{{ $message }}</span></div> @enderror
            @endforeach
            @foreach ($errors->keys() as $key)
                @if (str_starts_with($key, 'answers.') || str_starts_with($key, 'moreAnswers.')) <div data-field="{{ $key }}"><span class="field-error">{{ $errors->first($key) }} <a href="{{ route('customer.book', ['id' => $service->id]) }}" wire:navigate>Edit details</a></span></div> @endif
            @endforeach
        </section>

        <aside>
            <div class="panel summary">
                <div class="panel-head"><div><h2>Price breakdown</h2><p class="sub">Your service total</p></div></div>
                @include('customer::service.booking-coupon')
                @if ($bundle->hasSeveral())
                    @foreach ($bundle->services as $bundled)
                        <div class="row"><span>{{ $bundled->service->name }} &middot; {{ $bundled->package->name }}</span><b>{{ $bundled->price()->format() }}</b></div>
                    @endforeach
                @else
                    <div class="row"><span>{{ $package->name }}</span><b>{{ $service->isQuotationOnly() ? 'On quotation' : $money((int) $package->price_paise) }}</b></div>
                @endif
                @if ($fee > 0) <div class="row"><span>Visit fee{{ $bundle->hasSeveral() ? ' (charged once)' : '' }}</span><b>{{ $money($fee) }}</b></div> @endif
                @if ($coupon?->applies() && ! $coupon->discount->isZero())
                    <div class="row"><span>Coupon {{ $coupon->coupon->code }}</span><b>&minus; {{ $coupon->discount->format() }}</b></div>
                @endif
                <div class="rule"></div>
                <div class="total"><span>{{ $payOnline && $canPayOnline ? 'Amount to pay now' : 'Amount to pay after service' }}</span><strong>{{ $service->isQuotationOnly() ? \App\Models\Booking::PRICE_ON_QUOTATION : $money($total) }}</strong></div>
                @if ($service->isQuotationOnly())
                    <div class="note">The provider sends you a quotation. You accept it before the booking is confirmed.</div>
                @endif
                <div class="fine">If the provider finds extra work, they will agree it with you before doing it.</div>
                <button type="button" class="confirm" wire:click="confirm" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="confirmPayment">Confirm booking &rarr;</span>
                    <span wire:loading wire:target="confirmPayment">Confirming your payment&hellip;</span>
                </button>
                <div class="secure">&#128274; &nbsp; {{ $payOnline && $canPayOnline ? 'You pay securely on the next step' : 'Nothing is charged now' }}</div>
            </div>
            <div class="panel">
                <h2 style="margin-bottom:13px">Your booking includes</h2>
                <div class="benefits">
                    <div class="benefit"><span class="tick">&check;</span>Verified service professional</div>
                    <div class="benefit"><span class="tick">&check;</span>Booking status updates</div>
                </div>
            </div>
            <div class="panel">
                <h2 style="margin-bottom:13px">{{ $service->seller->store_name }}'s booking rules</h2>
                <div class="benefits">@include('customer::service.booking-rules', ['rules' => $rules, 'class' => 'benefit'])</div>
            </div>
        </aside>
    </div>
    @include('customer::payment.script')
</main>

@push('styles')
    <style>
        #bookingCheckout .monogram{display:grid;place-items:center;width:48px;height:48px;border-radius:12px;background:#f0eaff;color:var(--purple);font-weight:900}
        #bookingCheckout .service+.service{margin-top:14px;padding-top:14px;border-top:1px solid var(--line)}
        #bookingCheckout .pay.disabled{opacity:.5;cursor:not-allowed}
        #bookingCheckout [data-field] .field-error{margin-bottom:10px}
        @include('customer::service.css.booking-checkout')
    </style>
@endpush
