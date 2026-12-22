{{-- Makes slots: from date – to date, from time – to time, a slot every … --}}
@php
    use App\Models\ProviderSlot;

    $weekly = (bool) ($form['weekly'] ?? false);
    $today = \App\Support\IstDate::today();
    $last = $today->addDays(\App\Actions\Booking\Data\SlotPlan::MAX_AHEAD_DAYS)->format('Y-m-d');
@endphp
<div class="card">
    <div class="card-header pb-0">
        <h5 class="mb-1">Create slots</h5>
        <p class="f-light mb-0">Customers can book up to {{ \App\Booking\SlotCalendar::HORIZON_DAYS }} days ahead. Times are IST.</p>
    </div>
    <form class="card-body" wire:submit="create" novalidate>
        <div class="row g-3">
            <div class="col-sm-6" data-crud-field="form.from">
                <label class="form-label" for="slot-from">From date <span class="text-danger">*</span></label>
                <input id="slot-from" type="date" min="{{ $today->format('Y-m-d') }}" max="{{ $last }}" class="form-control @error('form.from') is-invalid @enderror" wire:model.live="form.from">
                @error('form.from')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-sm-6" data-crud-field="form.to">
                <label class="form-label" for="slot-to">To date @if (! $weekly)<span class="text-danger">*</span>@endif</label>
                <input id="slot-to" type="date" min="{{ $today->format('Y-m-d') }}" max="{{ $last }}" class="form-control @error('form.to') is-invalid @enderror" wire:model.live="form.to">
                @if ($weekly)
                    <div class="form-text">Leave blank to repeat with no end.</div>
                @endif
                @error('form.to')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <div class="form-check">
                    <input id="slot-weekly" type="checkbox" class="form-check-input" wire:model.live="form.weekly">
                    <label class="form-check-label" for="slot-weekly">Repeat every week</label>
                </div>
            </div>
            <div class="col-12" data-crud-field="form.days">
                <span class="form-label d-block">Days <span class="text-danger">*</span></span>
                <div class="d-flex flex-wrap gap-3">
                    @foreach (ProviderSlot::WEEKDAYS as $n => $name)
                        <div class="form-check mb-0">
                            <input id="slot-day-{{ $n }}" type="checkbox" class="form-check-input" value="{{ $n }}" wire:model.live="form.days">
                            <label class="form-check-label" for="slot-day-{{ $n }}">{{ substr($name, 0, 3) }}</label>
                        </div>
                    @endforeach
                </div>
                @error('form.days')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-sm-6" data-crud-field="form.from_time">
                <label class="form-label" for="slot-from-time">From time <span class="text-danger">*</span></label>
                <input id="slot-from-time" type="time" class="form-control @error('form.from_time') is-invalid @enderror" wire:model.live="form.from_time">
                @error('form.from_time')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-sm-6" data-crud-field="form.to_time">
                <label class="form-label" for="slot-to-time">To time <span class="text-danger">*</span></label>
                <input id="slot-to-time" type="time" class="form-control @error('form.to_time') is-invalid @enderror" wire:model.live="form.to_time">
                @error('form.to_time')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            @include('seller-booking::slots.breaks')
            <div class="col-sm-6" data-crud-field="form.interval">
                <label class="form-label" for="slot-interval">A slot every <span class="text-danger">*</span></label>
                <select id="slot-interval" class="form-select @error('form.interval') is-invalid @enderror" wire:model.live="form.interval">
                    @foreach (\App\Actions\Booking\Data\SlotPlan::INTERVALS as $minutes => $label)
                        <option value="{{ $minutes }}">{{ $label }}</option>
                    @endforeach
                </select>
                @error('form.interval')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-sm-6" data-crud-field="form.capacity">
                <label class="form-label" for="slot-capacity">Capacity <span class="text-danger">*</span></label>
                <input id="slot-capacity" type="number" min="1" max="{{ \App\Actions\Booking\Data\SlotPlan::MAX_CAPACITY }}" step="1" class="form-control @error('form.capacity') is-invalid @enderror" wire:model.live.debounce.400ms="form.capacity">
                <div class="form-text">Jobs at the same time.</div>
                @error('form.capacity')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </div>

        @if ($plan !== null && $freeDates !== [])
            <div class="border rounded p-3 mt-3">
                <strong>Preview</strong>
                <p class="mb-2">
                    @if ($plan->weekly)
                        Every {{ implode(', ', array_map(fn ($date): string => $date->format('l'), $freeDates)) }}
                        from {{ \App\Support\IstDate::date($plan->from) }}{{ $plan->to === null ? ', no end' : ' to '.\App\Support\IstDate::date($plan->to) }}.
                    @else
                        {{ \App\Support\IstDate::date($plan->from) }} to {{ \App\Support\IstDate::date($plan->to) }}: {{ count($freeDates) }} {{ count($freeDates) === 1 ? 'date' : 'dates' }}.
                    @endif
                    {{ count($plan->times) }} {{ count($plan->times) === 1 ? 'slot' : 'slots' }} a day.
                </p>
                <div class="d-flex flex-wrap gap-1">
                    @foreach (collect($plan->times)->map(fn (string $time): array => ['from' => $time, 'to' => null])->concat($plan->breaks)->sortBy('from') as $part)
                        @if ($part['to'] === null)
                            <span class="badge badge-light-primary">{{ ProviderSlot::clock($part['from']) }}</span>
                        @else
                            <span class="badge badge-light-warning text-dark">Break {{ ProviderSlot::clock($part['from']) }} – {{ ProviderSlot::clock($part['to']) }}</span>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif

        @if ($taken !== [])
            @include('seller-booking::slots.taken')
        @endif

        <button type="submit" class="btn btn-primary w-100 mt-3" wire:loading.attr="disabled" wire:target="create">Create slots</button>
    </form>
</div>
