{{-- "Delete selected" and "Delete by dates" on the slot screens (DeletesManySlots).
     Drawn by Livewire like the dialog of one slot. Expects $bulk, $day,
     $tickedSlots and $lastDate (Y-m-d). --}}
@php
    $repeating = $tickedSlots->filter(fn ($slot): bool => $slot->repeats());
    $count = $tickedSlots->count();
    $date = \App\Support\IstDate::date($day);
    $title = $bulk === 'dates' ? 'Delete slots by dates' : 'Delete '.$count.' '.($count === 1 ? 'slot' : 'slots');
@endphp
<div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="slot-bulk-title" wire:key="slot-bulk-{{ $bulk }}"
    style="background: rgba(0, 0, 0, .5);" wire:keydown.escape="closeBulk" x-data x-init="$el.focus()">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form class="modal-content" wire:submit="{{ $bulk === 'dates' ? 'deleteByDates' : 'deleteTicked' }}" novalidate>
            <div class="modal-header">
                <h5 class="modal-title" id="slot-bulk-title">{{ $title }}</h5>
                <button type="button" class="btn-close" aria-label="Close" wire:click="closeBulk"></button>
            </div>
            <div class="modal-body">
                @if ($bulk === 'dates')
                    <div class="row g-3 mb-3">
                        @foreach (['from' => 'From date', 'to' => 'To date'] as $field => $label)
                            <div class="col-sm-6" data-crud-field="deleteDates.{{ $field }}">
                                <label class="form-label" for="slot-delete-{{ $field }}">{{ $label }} <span class="text-danger">*</span></label>
                                <input id="slot-delete-{{ $field }}" type="date" min="{{ \App\Support\IstDate::today()->format('Y-m-d') }}" max="{{ $lastDate }}" class="form-control @error('deleteDates.'.$field) is-invalid @enderror" wire:model="deleteDates.{{ $field }}">
                                @error('deleteDates.'.$field)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                        @endforeach
                    </div>
                    <p class="f-light mb-1">Slots that repeat every week are deleted on these dates only and go on after them.</p>
                @elseif ($repeating->isNotEmpty())
                    @php($weekday = $repeating->first()->weekdayLabel())
                    <p class="mb-2">
                        @if ($repeating->count() === $count)
                            {{ $count === 1 ? 'This slot repeats' : 'These slots repeat' }} every {{ $weekday }}. Delete on:
                        @else
                            {{ $repeating->count() }} of them {{ $repeating->count() === 1 ? 'repeats' : 'repeat' }} every {{ $weekday }}, the rest {{ $count - $repeating->count() === 1 ? 'is' : 'are' }} on {{ $date }} only. Delete the repeating {{ $repeating->count() === 1 ? 'one' : 'ones' }} on:
                        @endif
                    </p>
                    <div class="form-check">
                        <input id="slot-bulk-date" type="radio" class="form-check-input" value="date" wire:model="bulkScope">
                        <label class="form-check-label" for="slot-bulk-date">This date only ({{ $date }})</label>
                    </div>
                    <div class="form-check mb-3">
                        <input id="slot-bulk-week" type="radio" class="form-check-input" value="week" wire:model="bulkScope">
                        <label class="form-check-label" for="slot-bulk-week">Every {{ $weekday }}</label>
                    </div>
                    <p class="f-light mb-1">Every {{ $weekday }} also deletes the dates you changed on their own.</p>
                @else
                    <p class="mb-1">{{ $count === 1 ? 'This slot is' : 'These slots are' }} on {{ $date }} only.</p>
                @endif
                <p class="f-light mb-0">Slots with a booking are not deleted.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" wire:click="closeBulk">Cancel</button>
                <button type="submit" class="btn btn-danger" wire:loading.attr="disabled">Delete</button>
            </div>
        </form>
    </div>
</div>
