{{-- The booking questions of each chosen service. Expects: $questionGroups, $bundle --}}
@foreach ($questionGroups as $group)
    @php($prefix = 'q'.\Illuminate\Support\Str::slug($group['field']))
    @if ($bundle->hasSeveral())
        <div class="question-title">{{ $group['service'] }}</div>
    @endif
    <div class="field-row" wire:key="{{ $prefix }}">
        @foreach ($group['questions'] as $question)
            @php($name = $group['field'].'.'.$question->id)
            <div class="field" style="margin-top:0" data-field="{{ $name }}">
                <label for="{{ $prefix }}-{{ $question->id }}">{{ mb_strtoupper($question->label) }} @if ($question->is_required)<span class="req">*</span>@endif</label>
                <select id="{{ $prefix }}-{{ $question->id }}" wire:model="{{ $name }}">
                    <option value="">Choose&hellip;</option>
                    @foreach ($question->optionList() as $option)
                        <option value="{{ $option }}">{{ $option }}</option>
                    @endforeach
                </select>
                @error($name) <span class="field-error">{{ $message }}</span> @enderror
            </div>
        @endforeach
    </div>
@endforeach
