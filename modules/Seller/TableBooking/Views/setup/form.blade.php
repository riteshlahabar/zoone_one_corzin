{{-- Makes slots: from date – to date, from time – to time, breaks, how long
     a slot lasts, the gap between slots, the tables in each and what
     customers can book in them. --}}
@php
    use App\Actions\TableBooking\Data\TableSlotPlan;
    use App\Support\IstDate;

    $weekly = (bool) ($form['weekly'] ?? false);
    $first = IstDate::today()->format('Y-m-d');
    $last = IstDate::today()->addDays(TableSlotPlan::MAX_AHEAD_DAYS)->format('Y-m-d');
    $dateCount = $plan === null ? 0 : count($plan->dates());
    $error = fn (string $field): string => $errors->has('form.'.$field) ? 'is-invalid' : '';
@endphp
<div class="card">
    <div class="card-header pb-0">
        <h5 class="mb-1">Create slots</h5>
        <p class="f-light mb-0">Customers can book up to {{ \App\TableBooking\TableBookingSettings::HORIZON_DAYS }} days ahead. Times are IST.</p>
    </div>
    <form class="card-body" wire:submit="create" novalidate>
        <div class="row g-3">
            <div class="col-sm-6" data-crud-field="form.from">
                <label class="form-label" for="slot-from">From date <span class="text-danger">*</span></label>
                <input id="slot-from" type="date" min="{{ $first }}" max="{{ $last }}" class="form-control {{ $error('from') }}" wire:model.live="form.from">
                @error('form.from')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-sm-6" data-crud-field="form.to">
                <label class="form-label" for="slot-to">To date @if (! $weekly)<span class="text-danger">*</span>@endif</label>
                <input id="slot-to" type="date" min="{{ $first }}" max="{{ $last }}" class="form-control {{ $error('to') }}" wire:model.live="form.to">
                @if ($weekly)<div class="form-text">Leave blank to repeat with no end.</div>@endif
                @error('form.to')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <div class="form-check form-check-inline">
                    <input id="slot-once" type="radio" class="form-check-input" name="slot-repeat" value="0" @checked(! $weekly) wire:click="$set('form.weekly', false)">
                    <label class="form-check-label" for="slot-once">These dates only</label>
                </div>
                <div class="form-check form-check-inline">
                    <input id="slot-weekly" type="radio" class="form-check-input" name="slot-repeat" value="1" @checked($weekly) wire:click="$set('form.weekly', true)">
                    <label class="form-check-label" for="slot-weekly">Repeat every week</label>
                </div>
            </div>
            <div class="col-12" data-crud-field="form.days">
                <span class="form-label d-block">Days <span class="text-danger">*</span></span>
                <div class="d-flex flex-wrap gap-3">
                    @foreach (\App\Support\TradingHours::DAY_NAMES as $n => $name)
                        <div class="form-check mb-0">
                            <input id="slot-day-{{ $n }}" type="checkbox" class="form-check-input" value="{{ $n }}" wire:model.live="form.days">
                            <label class="form-check-label" for="slot-day-{{ $n }}">{{ substr($name, 0, 3) }}</label>
                        </div>
                    @endforeach
                </div>
                @error('form.days')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-6" data-crud-field="form.from_time">
                <label class="form-label" for="slot-from-time">From time <span class="text-danger">*</span></label>
                <input id="slot-from-time" type="time" class="form-control {{ $error('from_time') }}" wire:model.live.blur="form.from_time">
                @error('form.from_time')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-6" data-crud-field="form.to_time">
                <label class="form-label" for="slot-to-time">To time <span class="text-danger">*</span></label>
                <input id="slot-to-time" type="time" class="form-control {{ $error('to_time') }}" wire:model.live.blur="form.to_time">
                @error('form.to_time')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            @include('seller-tablebooking::setup.breaks')
            <div class="col-sm-6" data-crud-field="form.length">
                <label class="form-label" for="slot-length">Each slot lasts <span class="text-danger">*</span></label>
                <select id="slot-length" class="form-select {{ $error('length') }}" wire:model.live="form.length">
                    @foreach (TableSlotPlan::LENGTHS as $minutes => $label)
                        <option value="{{ $minutes }}">{{ $label }}</option>
                    @endforeach
                </select>
                @error('form.length')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-sm-6" data-crud-field="form.gap">
                <label class="form-label" for="slot-gap">Gap between slots <span class="text-danger">*</span></label>
                <div class="input-group">
                    <input id="slot-gap" type="number" min="0" max="{{ TableSlotPlan::MAX_GAP }}" step="1" inputmode="numeric" class="form-control {{ $error('gap') }}" wire:model.live.debounce.400ms="form.gap" aria-describedby="slot-gap-unit slot-gap-help">
                    <span class="input-group-text" id="slot-gap-unit">minutes</span>
                </div>
                <div class="form-text" id="slot-gap-help">0 = back to back.</div>
                @error('form.gap')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-sm-6" data-crud-field="form.tables">
                <label class="form-label" for="slot-tables">Tables per slot <span class="text-danger">*</span></label>
                <input id="slot-tables" type="number" min="1" max="{{ max(1, $activeTables) }}" step="1" inputmode="numeric" class="form-control {{ $error('tables') }}" wire:model.live.debounce.400ms="form.tables">
                <div class="form-text">Up to {{ $activeTables }}, your active tables.</div>
                @error('form.tables')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-12" data-crud-field="form.options">
                <span class="form-label d-block" id="slot-options-label">Customers can book <span class="text-danger">*</span></span>
                @include('seller-tablebooking::setup.options', ['model' => 'form.options', 'prefix' => 'slot-option', 'invalid' => $errors->has('form.options')])
                @error('form.options')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </div>

        @if ($plan !== null)
            <div class="border rounded p-3 mt-3">
                <strong>Preview</strong>
                <p class="mb-2">
                    @if ($plan->weekly)
                        Every {{ implode(', ', array_map(fn (int $n): string => \App\Support\TradingHours::DAY_NAMES[$n], $plan->weekdays)) }}
                        from {{ IstDate::date($plan->from) }}{{ $plan->to === null ? ', no end' : ' to '.IstDate::date($plan->to) }}.
                    @else
                        {{ IstDate::date($plan->from) }} to {{ IstDate::date($plan->to) }}: {{ $dateCount }} {{ $dateCount === 1 ? 'date' : 'dates' }}.
                    @endif
                    {{ count($plan->times) }} {{ count($plan->times) === 1 ? 'slot' : 'slots' }} a day, {{ $plan->tables }} {{ $plan->tables === 1 ? 'table' : 'tables' }} each.
                </p>
                <div class="d-flex flex-wrap gap-1">
                    @foreach (collect($plan->times)->map(fn (string $time): array => ['from' => $time, 'to' => null])->concat($plan->breaks)->sortBy('from') as $part)
                        @if ($part['to'] === null)
                            <span class="badge badge-light-primary">{{ IstDate::time($part['from']) }}</span>
                        @else
                            <span class="badge badge-light-warning text-dark">Break {{ IstDate::time($part['from']) }} – {{ IstDate::time($part['to']) }}</span>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif

        <button type="submit" class="btn btn-primary w-100 mt-3" wire:loading.attr="disabled" wire:target="create">Create slots</button>
    </form>
</div>
