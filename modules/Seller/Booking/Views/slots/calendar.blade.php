<div class="card">
    <div class="card-header pb-0">
        <div class="d-flex justify-content-between align-items-center gap-2">
            <button type="button" class="btn btn-light btn-sm" wire:click="shiftMonth(-1)" @disabled(! $canGoBack) aria-label="Previous month"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>
            <h5 class="mb-0">{{ $monthStart->format('F Y') }}</h5>
            <button type="button" class="btn btn-light btn-sm" wire:click="shiftMonth(1)" @disabled(! $canGoOn) aria-label="Next month"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
        </div>
        <p class="f-light mb-0 mt-2">Click a date to see its slots. Click a later date to choose from – to.</p>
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
                        @class(['slot-cal-day', 'has-slots' => ! $cell['past'] && $cell['open'] > 0, 'all-off' => ! $cell['past'] && $cell['open'] === 0 && $cell['off'] > 0, 'in-range' => $cell['in_range'], 'selected' => $cell['date'] === $day->format('Y-m-d')])>
                        <strong>{{ $cell['day'] }}</strong>
                        @if (! $cell['past'] && $cell['open'] > 0)
                            <small>{{ $cell['open'] }} {{ $cell['open'] === 1 ? 'slot' : 'slots' }}</small>
                        @elseif (! $cell['past'] && $cell['off'] > 0)
                            <small>{{ $cell['off'] }} off</small>
                        @endif
                    </button>
                @endif
            @endforeach
        </div>
    </div>
</div>
