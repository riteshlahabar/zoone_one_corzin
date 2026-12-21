{{-- The new date and one of its free slots. Expects: $priceFixed, $quote, $timeSlots, $breakNotices, $noFreeTime, $minDate, $maxDate --}}
<div class="mb-2" data-crud-field="proposedDate">
    <label class="form-label" for="proposedDate">New date @if ($priceFixed)<span class="text-danger" aria-hidden="true">*</span>@else{{ '(optional)' }}@endif</label>
    <input id="proposedDate" type="date" min="{{ $minDate }}" max="{{ $maxDate }}" class="form-control @error('proposedDate') is-invalid @enderror" wire:model.live="proposedDate">
    @error('proposedDate')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
@if ($proposedDate !== '')
    <div class="mb-2" data-crud-field="proposedTime" wire:key="proposed-time-{{ $proposedDate }}">
        <label class="form-label" for="proposedTime">New time <span class="text-danger" aria-hidden="true">*</span></label>
        <select id="proposedTime" class="form-select @error('proposedTime') is-invalid @enderror" wire:model="proposedTime" @disabled($timeSlots === [])>
            <option value="">{{ $timeSlots === [] ? 'No free time' : 'Choose a free time' }}</option>
            @foreach ($timeSlots as $slot)
                <option value="{{ $slot['time'] }}">{{ $slot['label'] }} · {{ $slot['period'] }}</option>
            @endforeach
        </select>
        @error('proposedTime')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        @if ($timeSlots === [])<p class="f-light f-12 mb-0 mt-1" data-no-free-time>{{ $noFreeTime }}</p>@endif
        @foreach ($breakNotices as $notice)
            <p class="f-light f-12 mb-0 mt-1" data-break-notice wire:key="break-{{ $loop->index }}">{{ $notice }}</p>
        @endforeach
    </div>
@endif
