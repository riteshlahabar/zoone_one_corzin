{{-- Single-digit boxes for a one-time code, used wherever a code is typed.

         <x-otp-boxes model="code" id="otp-code" label="Six-digit code" autofocus>It works once.</x-otp-boxes>

     model      the Livewire string property that gets the whole code, as wire:model would
     id         id of the first box
     label      text above the boxes; the red * is added here
     length     number of boxes, 6 unless given; keep it equal to the server's digits rule
     autofocus  start in the first box when the boxes appear
     slot       optional hint under the boxes

     It is a whole .field (label, boxes, error, hint) and takes its border, colours and
     focus ring from the page's own ".field input", so it fits storefront and seller pages.
     The Livewire component only has to dispatch crud-focus-invalid for the model, as every
     form here does: a complete code was refused, so it is cleared; then the first empty box
     is focused. --}}
@props(['model', 'id', 'label', 'length' => 6, 'autofocus' => false])
<div @class(['field', 'otp-boxes', 'is-invalid' => $errors->has($model)]) data-field="{{ $model }}" wire:key="{{ $id }}-boxes"
    x-data="{
        code: $wire.entangle('{{ $model }}'),
        size: {{ (int) $length }},
        digits: [],
        init() {
            this.show(this.code);
            this.$watch('code', (value) => { if (value !== this.digits.join('')) this.show(value); });
            if ({{ $autofocus ? 'true' : 'false' }}) this.$nextTick(() => this.go(0));
        },
        boxes() { return Array.from(this.$root.querySelectorAll('[data-otp-box]')); },
        paint() { this.boxes().forEach((box, i) => box.value = this.digits[i]); },
        show(code) { this.digits = Array.from({ length: this.size }, (_, i) => (code || '')[i] || ''); this.paint(); },
        save() { this.paint(); this.code = this.digits.join(''); },
        go(i) { const box = this.boxes()[Math.min(Math.max(i, 0), this.size - 1)]; box.focus({ preventScroll: true }); box.select(); },
        fill(text, from) {
            const whole = text.match(new RegExp('\\b\\d{' + this.size + '}\\b'));
            const typed = (whole ? whole[0] : text.replace(/\D/g, '')).slice(0, this.size);
            if (typed === '') return this.paint();
            if (typed.length === this.size) from = 0;
            Array.from(typed).slice(0, this.size - from).forEach((digit, n) => this.digits[from + n] = digit);
            this.save();
            this.go(from + typed.length);
        },
        typed(box, i) {
            const old = this.digits[i];
            let text = box.value;
            if (text === '') { this.digits[i] = ''; return this.save(); }
            if (/\D/.test(text) && text.replace(/\D/g, '').length < 2) return this.paint();
            if (old !== '' && text.length === 2) text = text[0] === old ? text[1] : text[0];
            this.fill(text, i);
        },
        key(event, i) {
            if (event.ctrlKey || event.metaKey || event.altKey) return;
            const to = { ArrowLeft: i - 1, ArrowRight: i + 1, Home: 0, End: this.size - 1 }[event.key];
            if (to !== undefined) { event.preventDefault(); return this.go(to); }
            if (event.key !== 'Backspace') return;
            event.preventDefault();
            const at = this.digits[i] === '' ? Math.max(i - 1, 0) : i;
            this.digits[at] = '';
            this.save();
            this.go(at);
        },
        refused() {
            if (! this.digits.includes('')) { this.show(''); this.save(); }
            this.go(this.digits.indexOf(''));
        },
    }"
    x-on:crud-focus-invalid.window="if ($event.detail.field === '{{ $model }}') refused()">
    <style>
        .otp-boxes .otp-row { display: grid; gap: 8px; max-width: 360px; }
        .otp-boxes .otp-row input { min-width: 0; padding: 0; text-align: center; letter-spacing: 0; font-size: 20px; font-weight: 700; }
        .otp-boxes.is-invalid .otp-row input { border-color: var(--red, #d93025); }
        .otp-boxes.is-invalid .otp-row input:not(:focus) { box-shadow: none; }
    </style>
    <label id="{{ $id }}-label" for="{{ $id }}">{{ $label }}<span class="req">*</span></label>
    <div class="otp-row" role="group" aria-labelledby="{{ $id }}-label" aria-describedby="{{ $id }}-error {{ $id }}-hint"
        style="grid-template-columns: repeat({{ (int) $length }}, minmax(0, 1fr))">
        @for ($i = 0; $i < $length; $i++)
            <input id="{{ $i === 0 ? $id : $id.'-'.($i + 1) }}" type="text" inputmode="numeric" autocomplete="one-time-code" data-otp-box
                aria-label="Digit {{ $i + 1 }} of {{ $length }}" aria-required="true" aria-invalid="{{ $errors->has($model) ? 'true' : 'false' }}"
                x-on:input="typed($el, {{ $i }})" x-on:keydown="key($event, {{ $i }})" x-on:focus="$el.select()"
                x-on:paste.prevent="fill($event.clipboardData.getData('text'), {{ $i }})">
        @endfor
    </div>
    @error($model)
        <div id="{{ $id }}-error" class="field-error err" role="alert">{{ $message }}</div>
    @enderror
    @if ($slot->isNotEmpty())
        <div id="{{ $id }}-hint" class="hint">{{ $slot }}</div>
    @endif
</div>
