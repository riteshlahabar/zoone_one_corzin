{{-- One message's text: the box, a button for each field it can fill (added where
     the cursor is, with a space where it would touch a word or a link) and how it
     will read. The preview fills made-up values in the browser as the admin types
     and is written as text, never as HTML. --}}
<div class="wa-editor" data-crud-field="body" x-data="{
        samples: @js($samples),
        used: false,
        filled(text) {
            return (text ?? '').replace(/\{([^{}]*)\}/g, (code, name) => Object.hasOwn(this.samples, name) ? this.samples[name] : code).trim();
        },
        add(code) {
            const box = this.$refs.body;
            const [from, to] = this.used ? [box.selectionStart, box.selectionEnd] : [box.value.length, box.value.length];
            const before = /[})\].,:;!?\p{L}\p{M}\p{N}]$/u.test(box.value.slice(0, from)) ? ' ' : '';
            const after = /^[{(\p{L}\p{N}]/u.test(box.value.slice(to)) ? ' ' : '';
            box.focus();
            box.setRangeText(before + code + after, from, to, 'end');
            box.dispatchEvent(new Event('input', { bubbles: true }));
        },
    }">
    <label class="form-label" for="waBody">
        Text <span class="text-danger">*</span>
    </label>
    <textarea id="waBody" rows="4" maxlength="{{ \App\WhatsApp\Messages\MessageType::MAX_LENGTH }}"
        class="form-control @error('body') is-invalid @enderror"
        wire:model="body" x-ref="body" x-on:focus="used = true"></textarea>
    @error('body')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror

    <div class="f-light f-12 mt-2 mb-1" id="waFieldsHint">Press a field to add it where the cursor is.</div>
    <div class="d-flex flex-wrap gap-1" role="group" aria-labelledby="waFieldsHint">
        @foreach ($fields as $field)
            <button type="button" class="btn btn-outline-primary btn-xs wa-field" data-wa-field="{{ $field->value }}"
                x-on:click="add('{{ $field->code() }}')">{{ $field->label() }} <small>{{ $field->code() }}</small></button>
        @endforeach
    </div>

    <div class="f-light f-12 mt-3 mb-1">Preview (sample details)</div>
    <div class="wa-preview wa-text f-14" data-wa-preview wire:ignore x-text="filled($wire.body)"></div>

    <div class="d-flex flex-wrap gap-2 mt-3">
        <button type="button" class="btn btn-primary btn-sm" wire:click="save">Save</button>
        <button type="button" class="btn btn-light btn-sm" wire:click="useDefault">Use default text</button>
        <button type="button" class="btn btn-light btn-sm" wire:click="cancel">Cancel</button>
    </div>
</div>
