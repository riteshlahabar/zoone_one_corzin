{{--
    The enquiry window of a petrol pump or a trader (SendsStoreEnquiry), from the
    trader profile design. A trader is asked for a product, a quantity and more;
    a petrol pump gets the message only.
    Expects: $enquiryStore (?Seller, null while closed), $enquiryProducts (?array)
--}}
@if ($enquiryStore !== null)
    @php($forTrader = $enquiryProducts !== null)
    <div class="enq-backdrop" role="dialog" aria-modal="true" aria-labelledby="enq-title" wire:key="enquiry-window"
        wire:click.self="closeEnquiry" x-data x-on:keydown.escape.window="$wire.closeEnquiry()">
        <form class="enq-window" wire:submit="sendEnquiry" novalidate>
            <h3 id="enq-title">{{ $forTrader ? 'Send bulk purchase enquiry' : 'Send an enquiry' }}</h3>
            <p>{{ $forTrader ? 'Share your requirements with '.$enquiryStore->store_name.'.' : 'Ask '.$enquiryStore->store_name.' your question.' }}</p>

            @if ($forTrader)
                <div data-field="enquiry.product">
                    <label for="enq-product">Product</label>
                    <select id="enq-product" wire:model="enquiry.product">
                        @foreach ($enquiryProducts as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                        <option value="">{{ \App\Models\Enquiry::OTHER_PRODUCTS }}</option>
                    </select>
                    @error('enquiry.product')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                @foreach ([
                    ['quantity', 'Required quantity', 'e.g. 1,000 kg', \App\Actions\Booking\SendStoreEnquiryAction::MAX_QUANTITY, true],
                    ['grade', 'Required grade / quality', 'e.g. Premium, medium size', \App\Actions\Booking\SendStoreEnquiryAction::MAX_GRADE, false],
                    ['place', 'Delivery / pickup location', 'Enter your location', \App\Actions\Booking\SendStoreEnquiryAction::MAX_PLACE, false],
                ] as [$key, $label, $placeholder, $max, $required])
                    <div data-field="enquiry.{{ $key }}">
                        <label for="enq-{{ $key }}">{{ $label }}@if ($required) <span class="req">*</span>@endif</label>
                        <input id="enq-{{ $key }}" type="text" maxlength="{{ $max }}" placeholder="{{ $placeholder }}" autocomplete="off" wire:model="enquiry.{{ $key }}">
                        @error('enquiry.'.$key)<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                @endforeach
            @endif

            <div data-field="enquiry.message">
                <label for="enq-message">{{ $forTrader ? 'Additional requirements' : 'Your question' }}@unless ($forTrader) <span class="req">*</span>@endunless</label>
                <textarea id="enq-message" maxlength="{{ \App\Actions\Booking\SendEnquiryAction::MAX_LENGTH }}" wire:model="enquiry.message"
                    placeholder="{{ $forTrader ? 'Packaging, delivery date, target price...' : 'Ask anything about this station' }}"></textarea>
                @error('enquiry.message')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="enq-actions">
                <button type="button" class="enq-cancel" wire:click="closeEnquiry">Cancel</button>
                <button type="submit" class="enq-send" wire:loading.attr="disabled">Submit Enquiry</button>
            </div>
        </form>
    </div>
@endif
@push('styles')
    <style>
        .enq-backdrop{position:fixed;inset:0;z-index:200;display:flex;align-items:center;justify-content:center;padding:18px;background:#11173599}
        .enq-window{width:min(500px,100%);max-height:calc(100vh - 36px);overflow:auto;background:var(--white);border-radius:20px;padding:22px;box-shadow:0 25px 80px #080b2444}
        .enq-window h3{color:var(--navy);margin:0 0 6px;font-size:18px}
        .enq-window p{font-size:13px;color:var(--muted);line-height:1.6;margin:0;overflow-wrap:anywhere}
        .enq-window label{display:block;font-size:12px;font-weight:800;color:#69718a;margin:12px 0 5px}
        .enq-window .req{color:var(--red)}
        .enq-window :is(input,select,textarea){width:100%;border:1px solid var(--line);border-radius:9px;padding:10px;font:inherit;font-size:13px;color:var(--ink);background:var(--white)}
        .enq-window .is-invalid :is(input,select,textarea){border-color:var(--red)}
        .enq-window textarea{min-height:75px;resize:vertical}
        .enq-window .field-error{display:block;margin-top:5px;font-size:12px;color:var(--red)}
        .enq-actions{display:flex;gap:9px;margin-top:15px}
        .enq-actions button{flex:1;border:0;border-radius:9px;padding:12px;font:inherit;font-size:13px;font-weight:850;cursor:pointer}
        .enq-cancel{background:#f1f0f6;color:#68708a}
        .enq-send{background:var(--orange);color:var(--navy)}
        .enq-mine{margin:12px 0 0;padding:12px;border:1px solid var(--line);border-radius:12px;background:var(--surface);font-size:13px;line-height:1.6;color:var(--muted);overflow-wrap:anywhere}
        .enq-mine b{color:var(--navy)}
        .enq-mine .replied{color:var(--green)}
        .enq-mine span{white-space:pre-line}
    </style>
@endpush
