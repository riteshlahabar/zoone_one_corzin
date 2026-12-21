{{-- The breaks of the create form. Expects $breaks. --}}
<fieldset class="col-12" data-crud-field="form.breaks">
    <legend class="form-label fs-6 mb-1">Breaks</legend>
    @if ($breaks === [])
        <p class="f-light mb-2">No breaks. Add one, such as lunch, and no slot is made in that time.</p>
    @endif
    @foreach ($breaks as $i => $break)
        <div class="slot-break" wire:key="break-{{ $i }}">
            @foreach (['from' => 'Break '.($i + 1).' from', 'to' => 'to'] as $end => $label)
                @php $field = "form.breaks.{$i}.{$end}"; @endphp
                <div data-crud-field="{{ $field }}">
                    <label class="form-label" for="slot-break-{{ $i }}-{{ $end }}">{{ $label }} <span class="text-danger">*</span></label>
                    <input id="slot-break-{{ $i }}-{{ $end }}" type="time" class="form-control @error($field) is-invalid @enderror" wire:model.live="{{ $field }}" @error($field) aria-invalid="true" aria-describedby="slot-break-{{ $i }}-{{ $end }}-error" @enderror>
                    @error($field)<div id="slot-break-{{ $i }}-{{ $end }}-error" class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
            @endforeach
            <button type="button" class="btn btn-outline-danger btn-sm" wire:click="removeBreak({{ $i }})" title="Remove" aria-label="Remove break {{ $i + 1 }}"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
        </div>
    @endforeach
    @error('form.breaks')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
    @if (count($breaks) < \App\Actions\Booking\Data\SlotBreaks::MAX)
        <button type="button" class="btn btn-outline-primary btn-sm" wire:click="addBreak"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add break</button>
    @endif
</fieldset>
