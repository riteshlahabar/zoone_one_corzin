{{--
    The shop's other services, to book in the same visit. One that cannot join
    says why. Expects: $service, $bundle, $moreOptions
--}}
@if ($moreOptions !== [] || $errors->has('moreServices'))
    <div class="section" data-field="moreServices">
        <div class="section-title"><h3>Add more services from {{ $service->seller->store_name }}</h3><span>Optional</span></div>
        @if ($service->isQuotationOnly())
            <p class="sub">{{ \App\Booking\ServiceBundler::QUOTATION_ALONE }}</p>
        @elseif ($moreOptions !== [])
            <p class="sub more-hint">Tick what you need. The services are done one after another in the same visit, with one booking and one payment.</p>
            <div class="more-list">
                @foreach ($moreOptions as $option)
                    @php($other = $option['service'])
                    @php($several = $other->packages->count() > 1)
                    <div class="more {{ $option['ticked'] ? 'selected' : '' }} {{ $option['problem'] ? 'off' : '' }}" wire:key="more-{{ $other->id }}">
                        <label class="more-head">
                            <input type="checkbox" value="{{ $other->id }}" wire:model.live="moreServices" @disabled($option['problem'] !== null)>
                            <span class="more-name"><strong>{{ $other->name }}</strong>
                                <small>{{ $option['problem'] ?? ($several ? ($option['ticked'] ? $option['package']->name.' · ' : $other->packages->count().' packages · from ') : '').(new \App\Support\ServiceDuration($option['package']->duration_min_minutes, $option['package']->duration_max_minutes))->label() }}</small></span>
                            @unless ($other->isQuotationOnly())
                                <b>{{ $several && ! $option['ticked'] ? 'From ' : '' }}{{ \App\Support\Money::fromPaise((int) $option['package']->price_paise)->format() }}</b>
                            @endunless
                        </label>
                        @if ($option['ticked'] && $several)
                            <div class="field" data-field="morePackages.{{ $other->id }}">
                                <label for="morePackage{{ $other->id }}">PACKAGE FOR {{ mb_strtoupper($other->name) }} <span class="req">*</span></label>
                                <select id="morePackage{{ $other->id }}" wire:model.live="morePackages.{{ $other->id }}">
                                    @foreach ($other->packages as $package)
                                        <option value="{{ $package->id }}">{{ $package->name }} &middot; {{ \App\Support\ServicePrice::text($other, $package) }}</option>
                                    @endforeach
                                </select>
                                @error('morePackages.'.$other->id) <span class="field-error">{{ $message }}</span> @enderror
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
        @error('moreServices') <span class="field-error">{{ $message }}</span> @enderror
        @if ($bundle->hasSeveral())
            <div class="more-total" role="status"><span>{{ count($bundle->services) }} services &middot; {{ $bundle->duration()->label() }} in total</span><b>{{ $bundle->price()->format() }}</b></div>
        @endif
    </div>
@endif
