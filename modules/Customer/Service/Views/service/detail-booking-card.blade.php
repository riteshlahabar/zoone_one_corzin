{{-- The service page's booking card. Expects the detail view's variables. --}}
<aside class="booking-card">
    <h3>Book this service</h3>
    <p class="subtle">{{ $package->name }} &middot; pick a date and time</p>
    <div class="price-line">
        <strong>{{ \App\Support\ServicePrice::text($service, $package) }}</strong>
        @if ($drop)
            <del>{{ \App\Support\Money::fromPaise((int) $package->compare_at_price_paise)->format() }}</del>
            <span>{{ $drop }}% OFF</span>
        @endif
    </div>

    <div data-field="date">
        <label class="field-label" for="serviceDate">Select service date <span class="req">*</span></label>
        <input class="date-input" id="serviceDate" type="date" min="{{ $minDate }}" max="{{ $maxDate }}" wire:model.live="date">
        @error('date') <span class="field-error">{{ $message }}</span> @enderror
    </div>

    <div data-field="time">
        <span class="field-label">Available time slots <span class="req">*</span></span>
        <div class="slots" wire:loading.class="loading" wire:target="date,selectPackage">
            @forelse ($timeSlots as $slot)
                <button type="button" class="slot {{ $time === $slot['time'] ? 'active' : '' }}" wire:click="selectSlot('{{ $slot['time'] }}')"
                    @disabled(! $slot['available'])>{{ $slot['label'] }}</button>
            @empty
                <span class="empty-slots">No slots on this day. Try another date.</span>
            @endforelse
        </div>
        @error('time') <span class="field-error">{{ $message }}</span> @enderror
    </div>

    <div data-field="pincode">
        <label class="field-label" for="servicePin">Service location PIN code</label>
        <input class="date-input" id="servicePin" inputmode="numeric" maxlength="6" placeholder="Enter 6-digit PIN code" wire:model.live.debounce.500ms="pincode">
        @error('pincode')
            <span class="field-error">{{ $message }}</span>
        @else
            @if ($pincodeServed === true) <p class="notice ok">&check; This provider serves {{ $pincode }}.</p> @endif
            @if ($pincodeServed === false) <p class="notice bad">This provider does not visit {{ $pincode }}{{ $service->serves_at_provider ? ', but you can go to them.' : '.' }}</p> @endif
        @enderror
    </div>

    <div data-field="packageId">@error('packageId') <span class="field-error">{{ $message }}</span> @enderror</div>
    <button type="button" class="primary" wire:click="bookNow" wire:loading.attr="disabled">{{ $service->isQuotationOnly() ? 'Request quotation' : 'Book Now · '.$price->format() }}</button>
    <button type="button" class="secondary" wire:click="toggleEnquiry">Send an Enquiry</button>

    @if ($myEnquiry && ! $showEnquiry)
        <div class="notice" style="color:var(--muted)">
            <b style="color:var(--navy)">You asked:</b> {{ \Illuminate\Support\Str::limit($myEnquiry->message, 120) }}<br>
            @if ($myEnquiry->isAnswered())
                <b style="color:var(--green)">Provider replied:</b> {{ $myEnquiry->reply }}
            @else
                Waiting for the provider's reply.
            @endif
        </div>
    @endif
    @if ($enquirySent)
        <p class="notice ok">&check; Your question was sent. The provider's reply will appear here.</p>
    @endif
    @if ($showEnquiry)
        <div data-field="message">
            <label class="sr-only" for="enquiryMessage">Your question</label>
            <textarea id="enquiryMessage" maxlength="{{ \App\Actions\Booking\SendEnquiryAction::MAX_LENGTH }}" wire:model="message" placeholder="Ask the provider anything about this service"></textarea>
            @error('message') <span class="field-error">{{ $message }}</span> @enderror
            <button type="button" class="secondary" wire:click="sendEnquiry" wire:loading.attr="disabled">Send question</button>
        </div>
    @endif
    <p class="secure">&#128274; No payment now &middot; pay the provider after the service</p>
</aside>
