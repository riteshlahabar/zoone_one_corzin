<div class="card">
    <div class="card-header pb-0">
        <div class="d-flex justify-content-between align-items-center gap-2">
            <button type="button" class="btn btn-light btn-sm" wire:click="shiftMonth(-1)" @disabled(! $canGoBack) aria-label="Previous month"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>
            <h5 class="mb-0">{{ $monthStart->format('F Y') }}</h5>
            <button type="button" class="btn btn-light btn-sm" wire:click="shiftMonth(1)" @disabled(! $canGoOn) aria-label="Next month"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
        </div>
        <p class="f-light mb-0 mt-2">Click a free date for new slots, and a later one to choose from – to. A date that has slots opens for editing only.</p>
    </div>
    <div class="card-body">
        <div class="slot-cal">
            @foreach (\App\Models\ProviderSlot::WEEKDAYS as $name)
                <div class="slot-cal-head">{{ substr($name, 0, 3) }}</div>
            @endforeach
            @foreach ($cells as $i => $cell)
                @if ($cell === null)
                    <div wire:key="pad-{{ $i }}"></div>
                @else
                    <button type="button" wire:key="day-{{ $cell['date'] }}" wire:click="pickDate('{{ $cell['date'] }}')" @disabled($cell['past'])
                        @if (! $cell['past'] && $cell['open'] + $cell['off'] > 0) title="Already has slots. Click to see and edit them." @endif
                        @class(['slot-cal-day', 'has-slots' => ! $cell['past'] && $cell['open'] > 0, 'all-off' => ! $cell['past'] && $cell['open'] === 0 && $cell['off'] > 0, 'in-range' => $cell['in_range'], 'selected' => $cell['date'] === $day->format('Y-m-d')])>
                        <strong>{{ $cell['day'] }}</strong>
                        @if (! $cell['past'] && $cell['open'] > 0)
                            <small>{{ $cell['open'] }} {{ $cell['open'] === 1 ? 'slot' : 'slots' }}</small>
                        @elseif (! $cell['past'] && $cell['off'] > 0)
                            <small>{{ $cell['off'] }} off</small>
                        @endif
                        @if (! $cell['past'] && $cell['booked'] > 0)
                            <small class="slot-cal-booked"><i class="fa-solid fa-user" aria-hidden="true"></i> {{ $cell['booked'] }}<span class="visually-hidden"> {{ $cell['booked'] === 1 ? 'booking' : 'bookings' }}</span></small>
                        @endif
                    </button>
                @endif
            @endforeach
        </div>
        <p class="f-light mb-0 mt-3"><span class="slot-cal-booked"><i class="fa-solid fa-user" aria-hidden="true"></i></span> bookings that start on the date</p>
        @if ($daySlots->isNotEmpty())
            <p class="mb-0 mt-1" role="status">You already created slots for {{ \App\Support\IstDate::date($day) }}. Edit them in the list below, or pick another date for new slots.</p>
        @endif
    </div>
</div>
