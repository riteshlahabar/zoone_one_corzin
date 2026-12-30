{{-- The stay, then the rooms available for it. Expects: $store, $settings, $free, $shown, $picks --}}
@php
    use App\Support\IstDate;
    use Illuminate\Support\Str;
    $hours = $settings->cancelWindowHours;
@endphp
<div wire:key="choose" x-data x-init="window.scrollTo(0, 0)"
    x-on:lodging-rooms-shown.window="$nextTick(() => { const list = document.getElementById('found'); if (list && list.getBoundingClientRect().top > innerHeight - 160) list.scrollIntoView({ behavior: 'smooth' }) })">
    <section class="hero">
        <div>
            <div class="eyebrow">LODGING</div>
            <h1>{{ $store->store_name }}</h1>
            <p>{{ \App\Support\StoreAddress::line($store) }}</p>
        </div>
        <img src="{{ $store->smallCoverUrl() ?? asset('assets/customer/placeholder.svg') }}" alt="">
    </section>

    <div class="columns">
        <div>
            <form class="panel" wire:submit="search" novalidate>
                <h2>When will you stay?</h2>
                <div class="ask">
                    @include('customer::lodging.date', ['field' => 'checkIn', 'label' => 'Check-in', 'value' => $checkIn, 'min' => IstDate::today()])
                    @include('customer::lodging.date', ['field' => 'checkOut', 'label' => 'Check-out', 'value' => $checkOut, 'min' => IstDate::today()->addDay()])
                    @foreach (['guests' => 'Number of guests', 'rooms' => 'Number of rooms'] as $field => $label)
                        <div @class(['field', 'is-invalid' => $errors->has($field)]) data-field="{{ $field }}">
                            <label for="{{ $field }}">{{ $label }} <span class="req">*</span></label>
                            <input type="number" id="{{ $field }}" min="1" step="1" inputmode="numeric" wire:model="{{ $field }}"
                                @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                            @error($field)<span class="field-error" id="{{ $field }}-error" role="alert">{{ $message }}</span>@enderror
                        </div>
                    @endforeach
                </div>
                <button type="submit" class="btn primary full" wire:loading.attr="disabled" wire:target="search">Show available rooms</button>
            </form>

            <div data-field="roomType">
                @error('roomType')<p class="done bad" role="alert">{{ $message }}</p>@enderror
            </div>

            {{-- What was changed and not searched for yet hides the older answer. --}}
            <div class="answer" wire:dirty.class="changed">
                <p class="notice again">Press Show available rooms to see what is free for this stay.</p>
                <div class="found-rooms">@include('customer::lodging.free-rooms')</div>
            </div>
        </div>

        <aside>
            <div class="panel">
                <h2>Good to know</h2>
                <ul class="tips">
                    @include('customer::lodging.terms')
                    <li>Once the lodge accepts, you can cancel until <b>{{ $hours === 0 ? 'check-in' : $hours.' '.Str::plural('hour', $hours).' before check-in' }}</b> and get a full refund.</li>
                    <li>You pay for each night. The check-out date is not charged.</li>
                    <li>You pay online, then the lodge accepts your booking. Your rooms are held until it answers.</li>
                    <li>If the lodge does not accept, you get a full refund.</li>
                </ul>
            </div>
        </aside>
    </div>
</div>
