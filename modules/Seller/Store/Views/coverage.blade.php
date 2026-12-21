{{-- Delivery Areas / Service Areas, Cuba card markup. States use select2 (inside wire:ignore);
     cities and pincodes are type-ahead pickers fed from the pincode master. --}}
<div class="container-fluid">
    <div class="row">
        <div class="col-sm-12">
            <form wire:submit="save" novalidate>
                <div class="card">
                    <div class="card-header pb-0">
                        <h4 class="mb-0">{{ $title }}</h4>
                        <p class="f-light mb-0">Choose where customers can buy from you. Mix any of the options below.
                            Your choices are live only while your store is approved and your plan is active.</p>
                    </div>

                    <div class="card-body">
                        @if ($errors->any())
                            <div class="alert alert-danger dark" role="alert">
                                <p class="mb-0">Some choices need attention. See the messages below.</p>
                            </div>
                        @endif

                        <div class="alert alert-light-primary" role="note">
                            Your shop pincode <strong>{{ $shopPincode }}</strong> is always covered.
                        </div>

                        <div class="row g-3 mb-4" data-crud-field="allIndia">
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input id="coverage-all-india" class="form-check-input" type="checkbox" role="switch" wire:model.live="allIndia">
                                    <label class="form-check-label f-w-600" for="coverage-all-india">Sell to all India (every pincode)</label>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-12" data-crud-field="states">
                                <label class="form-label" for="coverage-states">States and union territories</label>
                                <div wire:ignore>
                                    <select id="coverage-states" class="form-select" multiple size="6" data-placeholder="Search and pick states">
                                        @foreach ($allStates as $stateName)
                                            <option value="{{ $stateName }}" @selected(in_array($stateName, $states, true))>{{ $stateName }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <p class="f-light f-12 mb-0">Every pincode in the chosen states.</p>
                                @if ($message = $errors->first('states') ?: $errors->first('states.*'))
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @endif
                            </div>

                            <div class="col-md-6" data-crud-field="cities">
                                <label class="form-label" for="coverage-city">Cities / districts</label>
                                <input id="coverage-city" type="text" class="form-control @if ($errors->has('cities') || $errors->has('cities.*')) is-invalid @endif"
                                    placeholder="Type 2+ letters, e.g. Pune" autocomplete="off" wire:model.live.debounce.300ms="cityTerm">
                                @if ($citySuggestions !== [])
                                    <div class="list-group mt-1">
                                        @foreach ($citySuggestions as $s)
                                            <button type="button" class="list-group-item list-group-item-action"
                                                wire:click="addCity({{ \Illuminate\Support\Js::from($s['state'].'|'.$s['city']) }})">
                                                {{ $s['city'] }}, <span class="f-light">{{ $s['state'] }}</span>
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                                @if ($unknownCity !== null)
                                    <p class="f-light f-12 mt-1 mb-0" role="status">
                                        No city or district starting with “{{ $unknownCity }}” is in our list yet. Check the spelling, try its district,
                                        or add its pincodes under “Specific pincodes”.
                                    </p>
                                @endif
                                @if ($message = $errors->first('cities') ?: $errors->first('cities.*'))
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @endif
                                <div class="d-flex flex-wrap gap-2 mt-2">
                                    @forelse ($cities as $key)
                                        @php([$st, $ct] = array_pad(explode('|', $key, 2), 2, ''))
                                        <span class="badge badge-light-primary f-12" wire:key="city-{{ md5($key) }}">
                                            {{ $ct }}, {{ $st }}
                                            <button type="button" class="btn p-0 ms-1 border-0 bg-transparent" aria-label="Remove {{ $ct }}"
                                                wire:click="removeCity({{ \Illuminate\Support\Js::from($key) }})">&times;</button>
                                        </span>
                                    @empty
                                        <span class="f-light f-12">No cities chosen.</span>
                                    @endforelse
                                </div>
                            </div>

                            <div class="col-md-6" data-crud-field="pincodes">
                                <label class="form-label" for="coverage-pincode">Specific pincodes</label>
                                <input id="coverage-pincode" type="text" inputmode="numeric" maxlength="6"
                                    class="form-control @if ($errors->has('pincodes') || $errors->has('pincodes.*')) is-invalid @endif"
                                    placeholder="Type 3+ digits, e.g. 411" autocomplete="off" wire:model.live.debounce.300ms="pincodeTerm">
                                @if ($pincodeSuggestions !== [])
                                    <div class="list-group mt-1">
                                        @foreach ($pincodeSuggestions as $s)
                                            <button type="button" class="list-group-item list-group-item-action"
                                                wire:click="addPincode('{{ $s['pincode'] }}')">
                                                <strong>{{ $s['pincode'] }}</strong> <span class="f-light">{{ $s['label'] }}</span>
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                                @if ($newPincode !== null)
                                    @include('seller-store::coverage-new-pincode')
                                @endif
                                @if ($message = $errors->first('pincodes') ?: $errors->first('pincodes.*'))
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @endif
                                <div class="d-flex flex-wrap gap-2 mt-2">
                                    @forelse ($pincodes as $pin)
                                        <span class="badge badge-light-primary f-12" wire:key="pin-{{ $pin }}">
                                            {{ $pin }}
                                            <button type="button" class="btn p-0 ms-1 border-0 bg-transparent" aria-label="Remove {{ $pin }}"
                                                wire:click="removePincode('{{ $pin }}')">&times;</button>
                                        </span>
                                    @empty
                                        <span class="f-light f-12">No extra pincodes chosen.</span>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card-footer d-flex gap-2">
                        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="save">Save {{ $title }}</span>
                            <span wire:loading wire:target="save">Saving…</span>
                        </button>
                        <a href="{{ route('seller.dashboard') }}" class="btn btn-light">Cancel</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @script
        <script>
            const el = document.getElementById('coverage-states');
            // The browser's Back button brings back this page's old HTML, with
            // select2's box and its option ids still in it but nothing behind
            // them. Start clean, and choose what the component holds.
            if (el.nextElementSibling?.classList.contains('select2')) {
                el.nextElementSibling.remove();
            }
            [el, ...el.options].forEach((node) => node.removeAttribute('data-select2-id'));
            Array.from(el.options).forEach((o) => { o.selected = $wire.states.includes(o.value); });

            const sync = () => $wire.set('states', Array.from(el.selectedOptions).map((o) => o.value), false);
            const wire = () => {
                if (window.jQuery && window.jQuery.fn.select2) {
                    window.jQuery(el).select2({
                        width: '100%',
                        placeholder: el.dataset.placeholder,
                        language: { noResults: () => 'No state or union territory matches. Check the spelling.' },
                    }).on('change', sync);
                } else {
                    el.addEventListener('change', sync);
                }
            };

            if (!document.querySelector('link[data-select2]')) {
                const css = document.createElement('link');
                css.rel = 'stylesheet';
                css.href = @js(asset('assets/css/vendors/select2.css'));
                css.dataset.select2 = '1';
                document.head.appendChild(css);
            }

            if (window.jQuery && window.jQuery.fn.select2) {
                wire();
            } else {
                const tag = document.createElement('script');
                tag.src = @js(asset('assets/js/select2/select2.full.min.js'));
                tag.onload = wire;
                tag.onerror = wire;
                document.head.appendChild(tag);
            }
        </script>
    @endscript
</div>
