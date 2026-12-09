{{-- A Both store's add screen: product or service. Picking the other one
     opens that form (switchKind), so each kind keeps its own fields. --}}
<div class="d-flex flex-wrap gap-4" id="field-kind" role="radiogroup" aria-label="What are you adding?">
    @foreach (\App\Enums\ItemKind::cases() as $kind)
        <div class="form-check radio radio-primary mb-0">
            <input class="form-check-input @error('form.kind') is-invalid @enderror" type="radio"
                id="kind-{{ $kind->value }}" name="kind" value="{{ $kind->value }}"
                @checked(($this->form['kind'] ?? '') === $kind->value)
                wire:click="switchKind('{{ $kind->value }}')">
            <label class="form-check-label mb-0" for="kind-{{ $kind->value }}">{{ $kind->label() }}</label>
        </div>
    @endforeach
</div>
<p class="f-light f-12 mt-1 mb-0">A product is stocked and delivered; a service is booked into your weekly slots.</p>
