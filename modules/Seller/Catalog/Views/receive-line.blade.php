{{-- "You will receive ₹X" under a price box (ShowsWhatYouReceive). Drawn with
     the page from the saved or typed price, then asked again as the seller
     types, without drawing the page. $for: unit, booking or visit.
     Under a CRUD field ($field) the box and its model come from the field. --}}
@php
    $model ??= $field->wireModel();
    $input ??= 'field-'.$field->key;
    $line = $this->receiveLine((string) data_get($this, $model), $for);
@endphp
<div data-receive-line @class(['f-12 mt-1', 'text-danger' => $line['warn'], 'text-success' => ! $line['warn']]) @if ($line['text'] === '') hidden @endif
    x-data="{ asked: 0, async ask(price) {
        const n = ++this.asked;
        const line = await this.$wire.receiveLine(price, @js($for));
        if (n !== this.asked || ! line) return;
        this.$refs.text.textContent = line.text;
        this.$refs.note.textContent = line.note;
        this.$el.classList.toggle('text-danger', line.warn);
        this.$el.classList.toggle('text-success', ! line.warn);
        this.$el.hidden = line.text === '';
    } }"
    x-init="const box = document.getElementById(@js($input)); let wait;
        box?.addEventListener('input', () => { clearTimeout(wait); wait = setTimeout(() => ask(box.value), 300); })">
    <span x-ref="text">{{ $line['text'] }}</span>
    <span x-ref="note" class="d-block f-light">{{ $line['note'] }}</span>
</div>
