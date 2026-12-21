{{--
    `/book/{id}` — step 1. Content is the <main> of `zoone_one_service_booking.html`,
    scoped to #bookingForm. The design's two fixed selects (home size,
    cleaning type) are the category's booking questions, set by admin.
--}}
@php
    $duration = new \App\Support\ServiceDuration($package->duration_min_minutes, $package->duration_max_minutes);
    $atCustomer = $location === \App\Enums\ServiceLocation::AtCustomer->value;
    $chosen = $addresses->firstWhere('id', $addressId);
@endphp
<main id="bookingForm" class="wrap">
    <div class="breadcrumb">
        <a href="{{ route('customer.home') }}" wire:navigate>Home</a> &nbsp; / &nbsp;
        <a href="{{ route('customer.services') }}" wire:navigate>Services</a> &nbsp; / &nbsp;
        <a href="{{ route('customer.services.show', ['id' => $service->id]) }}" wire:navigate>{{ $service->name }}</a> &nbsp; / &nbsp;
        <b>Book a service</b>
    </div>

    @php($heroPhoto = \App\Support\ItemPhotoUrl::cssUrl($service->image_path))
    <section class="hero" @if ($heroPhoto) style="--hero-photo: {{ $heroPhoto }}" @endif>
        <div class="hero-copy">
            <div class="eyebrow">{{ $service->category?->name }}</div>
            <h1>Book trusted professionals.<br>Enjoy more of your day.</h1>
            <p>Tell us what you need and where, then pick a time with {{ $service->seller->store_name }}.</p>
            <div class="hero-tags"><span>&check; Verified provider</span><span>&check; Pay after service</span><span>&check; Free cancellation</span></div>
        </div>
        @unless ($rating->isUnrated())
            <div class="hero-badge"><strong>{{ number_format($rating->average, 1) }} / 5 <span style="color:#d99a21">&#9733;</span></strong><small>{{ $rating->label() }}</small></div>
        @endunless
    </section>

    <div class="progress">
        @foreach ([['Service details', 'Tell us what you need'], ['Provider', $service->seller->store_name], ['Date & time', 'Pick your slot'], ['Confirm', 'Review your booking']] as $i => [$label, $hint])
            @if ($i > 0) <div class="progress-line"></div> @endif
            <div class="progress-item {{ $i === 0 ? 'active' : ($i === 1 ? 'done' : '') }}">
                <span class="progress-num">{!! $i === 1 ? '&check;' : $i + 1 !!}</span>
                <div><strong>{{ $label }}</strong><small>{{ $hint }}</small></div>
            </div>
        @endforeach
    </div>

    <form class="layout" wire:submit="continue" novalidate>
        <section class="panel">
            <div class="panel-head">
                <div><h2>Let&rsquo;s get your service booked</h2><p class="sub">Review your selection and share a few details to get started.</p></div>
                <span class="step-label">STEP 01 / 04</span>
            </div>

            <div class="service-card">
                <img src="{{ \App\Support\ItemPhotoUrl::small($service->image_path) ?? asset('assets/customer/placeholder.svg') }}" alt="{{ $service->name }}">
                <div class="service-info">
                    <div class="category">{{ mb_strtoupper($service->category?->name ?? '') }}</div>
                    <h3>{{ $service->name }}</h3>
                    <p>{{ $service->seller->store_name }}</p>
                    <div class="service-meta">
                        <span class="star">&#9733; <b style="color:#42475a">{{ $rating->isUnrated() ? 'New' : number_format($rating->average, 1) }}</b></span>
                        <span>{{ $duration->label() }}</span>
                    </div>
                    <div class="starting">{{ \App\Support\ServicePrice::text($service, $package) }} <small>{{ $package->name }}</small></div>
                </div>
            </div>

            <div class="section">
                <div class="section-title"><h3>Choose a package <span class="req">*</span></h3><span>{{ $service->packages->count() }} options</span></div>
                <div class="field" data-field="packageId" style="margin-top:0">
                    <label for="bookPackage" class="sr-only">Package</label>
                    <select id="bookPackage" wire:model.live="packageId">
                        @foreach ($service->packages as $option)
                            <option value="{{ $option->id }}">{{ $option->name }} &middot; {{ \App\Support\ServicePrice::text($service, $option) }}</option>
                        @endforeach
                    </select>
                    @error('packageId') <span class="field-error">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="section">
                <div class="section-title"><h3>Where will the service take place? <span class="req">*</span></h3><span>Select one</span></div>
                <div class="choices" data-field="location">
                    @if ($service->serves_at_customer)
                        <label class="choice {{ $atCustomer ? 'selected' : '' }}"><input type="radio" value="at_customer" wire:model.live="location">
                            <span class="choice-icon">&#8962;</span><span><strong>At my location</strong><small>The provider visits your address{{ $service->visit_fee_paise > 0 ? ' · visit fee '.\App\Support\Money::fromPaise((int) $service->visit_fee_paise)->format() : '' }}.</small></span></label>
                    @endif
                    @if ($service->serves_at_provider)
                        <label class="choice {{ $location === 'at_provider' ? 'selected' : '' }}"><input type="radio" value="at_provider" wire:model.live="location">
                            <span class="choice-icon">&#8599;</span><span><strong>At provider location</strong><small>You visit {{ $service->seller->address_line }}, {{ $service->seller->city }}.</small></span></label>
                    @endif
                    @if ($service->serves_online)
                        <label class="choice selected"><input type="radio" value="online" wire:model.live="location">
                            <span class="choice-icon">&#9741;</span><span><strong>Online</strong><small>Done online. No address is needed.</small></span></label>
                    @endif
                </div>
                @error('location') <span class="field-error">{{ $message }}</span> @enderror
            </div>

            @if ($atCustomer)
                @include('customer::service.booking-form-address')
            @endif

            <div class="section">
                <div class="section-title"><h3>Tell us a little more</h3><span>Helps the provider prepare</span></div>
                @if ($questions->isNotEmpty())
                    <div class="field-row">
                        @foreach ($questions as $question)
                            <div class="field" style="margin-top:0" data-field="answers.{{ $question->id }}">
                                <label for="q{{ $question->id }}">{{ mb_strtoupper($question->label) }} @if ($question->is_required)<span class="req">*</span>@endif</label>
                                <select id="q{{ $question->id }}" wire:model="answers.{{ $question->id }}">
                                    <option value="">Choose&hellip;</option>
                                    @foreach ($question->optionList() as $option)
                                        <option value="{{ $option }}">{{ $option }}</option>
                                    @endforeach
                                </select>
                                @error('answers.'.$question->id) <span class="field-error">{{ $message }}</span> @enderror
                            </div>
                        @endforeach
                    </div>
                @endif
                <div class="field" data-field="notes">
                    <label for="bookNotes">SPECIAL INSTRUCTIONS <span style="font-weight:500;color:#9a9eac">(OPTIONAL)</span></label>
                    <textarea id="bookNotes" maxlength="500" wire:model="notes" placeholder="Any areas needing extra attention? Share access instructions or preferences…"></textarea>
                    @error('notes') <span class="field-error">{{ $message }}</span> @enderror
                </div>
            </div>
        </section>

        <aside class="aside">
            <div class="panel">
                <div class="summary-top"><div class="summary-icon">&#9636;</div><div><strong>Your booking summary</strong><small>Review before you continue</small></div></div>
                <div class="summary-row"><span>Selected service</span><b>{{ $service->name }}</b></div>
                <div class="summary-row"><span>Package</span><b>{{ $package->name }}</b></div>
                <div class="summary-row"><span>Provider</span><b>{{ $service->seller->store_name }}</b></div>
                <div class="summary-row"><span>Service location</span><b>{{ $atCustomer ? ($chosen?->city ?? 'Choose an address') : 'At the provider' }}</b></div>
                <div class="summary-row"><span>Estimated duration</span><b>{{ $duration->label() }}</b></div>
                <div class="rule"></div>
                <div class="total"><span>Package price</span><strong>{{ $service->isQuotationOnly() ? 'On quotation' : \App\Support\Money::fromPaise((int) $package->price_paise)->format() }}</strong></div>
                <div class="note">{{ $atCustomer && $service->visit_fee_paise > 0 ? 'A visit fee of '.\App\Support\Money::fromPaise((int) $service->visit_fee_paise)->format().' is added for a home visit. ' : '' }}You pay the provider after the service.</div>
                <button type="submit" class="cta" wire:loading.attr="disabled">Continue to date &amp; time &nbsp; &rarr;</button>
                <div class="secure-note">&#128274; &nbsp; No payment required at this step</div>
            </div>
            <div class="panel">
                <div class="panel-head" style="margin-bottom:14px"><div><h2>Why book with {{ \App\Support\BusinessName::current() }}?</h2><p class="sub">A smoother way to get things done.</p></div></div>
                <div class="benefits">
                    <div class="benefit"><span class="tick">&check;</span>Verified service professionals</div>
                    <div class="benefit"><span class="tick">&check;</span>Price shown before you book</div>
                    <div class="benefit"><span class="tick">&check;</span>Booking updates in one place</div>
                    <div class="benefit"><span class="tick">&check;</span>Free cancellation before the visit</div>
                </div>
            </div>
        </aside>
    </form>
</main>

@push('styles')
    <style>
        #bookingForm{--paper:#fff;--lav:#f3f0fb}
        #bookingForm .addresses{display:grid;gap:10px}
        #bookingForm .address{cursor:pointer}
        #bookingForm .address.selected{border-color:var(--purple);background:#f4f0ff}
        #bookingForm .address input{accent-color:var(--purple)}
        @include('customer::service.css.booking-form')
    </style>
@endpush
