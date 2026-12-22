{{-- Delivery Areas / Service Areas, Cuba card markup. State, City and Pincode
     are x-panel.tick-dropdown; a pincode new to the list is added below them. --}}
<div class="container-fluid">
    <div class="row">
        <div class="col-sm-12">
            <form wire:submit="save" novalidate>
                <div class="card">
                    <div class="card-header pb-0">
                        <h4 class="mb-0">{{ $title }}</h4>
                        <p class="f-light mb-0">Choose where customers can buy from you.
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

                        @foreach ($dropdowns['gone'] as $place)
                            <div class="alert alert-light-warning" role="alert">
                                <strong>{{ $place }}</strong> is no longer a city in our list, so it reaches no customer.
                                Untick it under City and choose its district instead.
                            </div>
                        @endforeach

                        <div class="row g-3 mb-4" data-crud-field="allIndia">
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input id="coverage-all-india" class="form-check-input" type="checkbox" role="switch" wire:model.live="allIndia">
                                    <label class="form-check-label f-w-600" for="coverage-all-india">Sell to all India (every pincode)</label>
                                </div>
                                @if ($allIndia)
                                    <p class="f-light f-12 mb-0 mt-1">Every pincode is covered. State, City and Pincode are not needed.</p>
                                @endif
                            </div>
                        </div>

                        <div class="row g-3 mb-4">
                            @foreach ([
                                ['field' => 'states', 'label' => 'State', 'noun' => 'states', 'group' => null,
                                    'help' => 'Tick a state: all its cities are covered until you choose some.'],
                                ['field' => 'cities', 'label' => 'City / district', 'noun' => 'cities', 'group' => 'allCities',
                                    'help' => 'Untick All to choose only some cities.', 'none' => 'No city found. Try its district, or add its pincode below.'],
                                ['field' => 'pincodes', 'label' => 'Pincode', 'noun' => 'pincodes', 'group' => 'allPincodes',
                                    'help' => 'Tick cities to choose their pincodes.'],
                            ] as $box)
                                @php($message = $errors->first($box['field']) ?: $errors->first($box['field'].'.*'))
                                <div class="col-md-4" data-crud-field="{{ $box['field'] }}" wire:key="coverage-{{ $box['field'] }}">
                                    <label class="form-label" for="coverage-{{ $box['field'] }}">{{ $box['label'] }}</label>
                                    <x-panel.tick-dropdown id="coverage-{{ $box['field'] }}" :noun="$box['noun']" :model="$box['field']"
                                        :group-model="$box['group']" :menu="$dropdowns[$box['field']]" all-action="tickAll('{{ $box['field'] }}')"
                                        :disabled="$allIndia" :invalid="$message !== ''" :none="$box['none'] ?? null" />
                                    @if ($message !== '')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @endif
                                    <p class="f-light f-12 mb-0 mt-1">{{ $box['help'] }}</p>
                                </div>
                            @endforeach
                        </div>

                        <div data-crud-field="pincodeTerm">
                            <label class="form-label" for="coverage-pincode">A pincode not in our list?</label>
                            <input id="coverage-pincode" type="text" inputmode="numeric" maxlength="6" @disabled($allIndia)
                                class="form-control @error('pincodeTerm') is-invalid @enderror" style="max-width: 260px"
                                placeholder="6-digit pincode, e.g. 560099" autocomplete="off" wire:model.live.debounce.300ms="pincodeTerm">
                            @if ($knownPincode !== null)
                                <p class="f-light f-12 mt-1 mb-0" role="status">{{ $knownPincode }}</p>
                            @elseif ($newPincode !== null)
                                @include('seller-store::coverage-new-pincode')
                            @endif
                            @error('pincodeTerm') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            <div class="d-flex flex-wrap gap-2 mt-2">
                                @foreach ($newPlaces as $pin => $place)
                                    <span class="badge badge-light-primary f-12" wire:key="new-pin-{{ $pin }}">
                                        {{ $pin }} · {{ $place['city'] }}, {{ $place['state'] }}
                                        <button type="button" class="btn p-0 ms-1 border-0 bg-transparent" aria-label="Remove {{ $pin }}"
                                            wire:click="removeNewPincode('{{ $pin }}')">&times;</button>
                                    </span>
                                @endforeach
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
</div>
