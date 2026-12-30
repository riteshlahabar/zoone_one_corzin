{{-- The facilities of a room type or of a whole lodge (ListsFacilities): one row for each,
     an icon and a name. The icons are picked in one popup, shared by the rows. --}}
@php
    use App\Enums\FacilityIcon;
    use App\Lodging\Facility;
    use Illuminate\Support\Js;
@endphp
<div x-data="{ row: null }"
    x-on:lodging-facility-added.window="setTimeout(() => document.getElementById($event.detail.field)?.focus(), 60)">
    <p class="f-light f-12 mb-2">Optional, up to {{ Facility::MAX }}. Customers see the icon and the name of each.</p>
    <div class="row g-3" data-crud-field="facilityNames">
        @foreach ($this->facilityNames as $key => $name)
            @php($icon = $this->facilityIcon($key))
            <div class="col-12 col-xl-6" wire:key="facility-{{ $key }}">
                <div class="border rounded p-2 h-100">
                    <div class="d-flex align-items-start gap-2">
                        <div data-crud-field="facilityIcons.{{ $key }}">
                            <span class="form-label f-12 d-block mb-1" id="facility-icon-{{ $key }}">Icon <span class="text-danger" aria-hidden="true">*</span><span class="visually-hidden">required</span></span>
                            <button type="button" @class(['btn px-2 text-nowrap', 'btn-outline-danger' => $errors->has('facilityIcons.'.$key), 'btn-outline-primary' => ! $errors->has('facilityIcons.'.$key)])
                                x-on:click="row = {{ Js::from($key) }}; $refs.icons.showPopover()" aria-haspopup="dialog" style="min-height: 37px"
                                aria-label="Icon of facility {{ $loop->iteration }}, required: {{ $icon?->label() ?? 'not chosen' }}" title="{{ $icon?->label() ?? 'Choose an icon' }}">
                                @if ($icon)<x-lodging.facility-icon :icon="$icon" class="fa-fw" />@else Choose @endif
                                <i class="fa-solid fa-caret-down ms-1" aria-hidden="true"></i></button>
                        </div>
                        <div class="flex-grow-1" style="min-width: 0" data-crud-field="facilityNames.{{ $key }}">
                            <label class="form-label f-12 mb-1" for="facility-{{ $key }}">Facility name <span class="text-danger" aria-hidden="true">*</span><span class="visually-hidden">required</span></label>
                            <div class="input-group flex-nowrap">
                                <input type="text" id="facility-{{ $key }}" class="form-control @error('facilityNames.'.$key) is-invalid @enderror"
                                    wire:model="facilityNames.{{ $key }}" wire:keydown.enter.prevent="addFacility" maxlength="{{ Facility::NAME_LENGTH }}"
                                    placeholder="Free Wi-Fi" autocomplete="off">
                                <button type="button" class="btn btn-outline-danger px-2" wire:click="removeFacility({{ Js::from($key) }})"
                                    title="Remove this facility" aria-label="Remove facility {{ $loop->iteration }}">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                            </div>
                        </div>
                    </div>
                    @error('facilityIcons.'.$key)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    @error('facilityNames.'.$key)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
            </div>
        @endforeach
    </div>
    @error('facilityNames')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    <button type="button" class="btn btn-outline-primary btn-sm mt-2" wire:click="addFacility" @disabled(count($this->facilityNames) >= Facility::MAX)>
        <i class="fa-solid fa-plus" aria-hidden="true"></i> Add facility</button>

    <div popover x-ref="icons" role="dialog" aria-label="Choose an icon"
        style="width: min(560px, calc(100vw - 24px)); max-height: calc(100dvh - 24px); padding: 0; border: 0; border-radius: 12px; overflow-y: auto; background: none; box-shadow: 0 12px 40px rgba(0, 0, 0, .3)">
        <div class="card mb-0 p-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="mb-0">Choose an icon</h6>
                <button type="button" class="btn-close" aria-label="Close" x-on:click="$refs.icons.hidePopover()"></button>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(84px, 1fr)); gap: 8px">
                @foreach (FacilityIcon::cases() as $choice)
                    <button type="button" class="btn btn-light border h-100 px-1 py-2 lh-sm f-12 d-flex flex-column align-items-center text-wrap" x-on:click="$refs.icons.hidePopover(); $wire.chooseFacilityIcon(row, {{ Js::from($choice->value) }})">
                        <x-lodging.facility-icon :icon="$choice" class="mb-1 f-20" />{{ $choice->label() }}</button>
                @endforeach
            </div>
        </div>
    </div>
</div>
