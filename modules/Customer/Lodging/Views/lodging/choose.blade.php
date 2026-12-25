{{-- The stay, then the room types free for it. Expects: $store, $settings, $free --}}
@php
    use App\Support\IstDate;
    use Illuminate\Support\Str;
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
                <button type="submit" class="btn primary full" wire:loading.attr="disabled" wire:target="search">Show free rooms</button>
            </form>

            <div data-field="roomType">
                @error('roomType')<p class="done bad" role="alert">{{ $message }}</p>@enderror
            </div>

            {{-- What was changed and not searched for yet hides the older answer. --}}
            <p class="notice again" wire:dirty.block>Press Show free rooms to see what is free for this stay.</p>
            <div wire:dirty.remove>
                @if ($free === null)
                    <p class="notice again">Correct what is marked in red, then press Show free rooms.</p>
                @else
                    @php($nights = (int) IstDate::parse($checkIn)->diffInDays(IstDate::parse($checkOut)))
                    <h2 class="found" id="found">
                        {{ $free->isEmpty() ? 'No free rooms' : 'Free rooms' }}
                        <small>{{ IstDate::date(IstDate::parse($checkIn)) }} to {{ IstDate::date(IstDate::parse($checkOut)) }}, {{ $nights }} {{ Str::plural('night', $nights) }}, {{ (int) $guests }} {{ Str::plural('guest', (int) $guests) }}, {{ (int) $rooms }} {{ Str::plural('room', (int) $rooms) }}</small>
                    </h2>
                    @if ($free->isEmpty())
                        <p class="notice">{{ (int) $rooms === 1 ? 'No room' : 'No room type with '.(int) $rooms.' rooms' }} for {{ (int) $guests }} {{ Str::plural('guest', (int) $guests) }} is free on these nights. Please try other dates{{ (int) $rooms === 1 ? '' : ' or fewer rooms' }}.</p>
                    @else
                        <ul class="rooms">
                            @foreach ($free as $room)
                                @include('customer::lodging.room')
                            @endforeach
                        </ul>
                    @endif
                @endif
            </div>
        </div>

        <aside>
            <div class="panel">
                <h2>Good to know</h2>
                <ul class="tips">
                    @include('customer::lodging.terms')
                    <li>You pay for each night. The check-out date is not charged.</li>
                    <li>You pay online, then the lodge accepts your booking. Your rooms are held until it answers.</li>
                    <li>If the lodge does not accept, you get a full refund.</li>
                </ul>
            </div>
        </aside>
    </div>
</div>
