{{-- The Qty column of the Stock & price board: a box per row that carries
     stock (each variation of a product that has them) with its own Save.
     "Save all changes" sends every box whose value differs from data-was.
     The key holds the saved value, so a saved box is drawn afresh and one that
     failed keeps what was typed. A row ZooneOne withdrew stays locked. --}}
@php($options = $row->kind === \App\Enums\ItemKind::Product ? $row->options() : collect())
@forelse ($options as $option)
    @php($qty = $option->stock_qty === null ? '' : (string) $option->stock_qty)
    @php($locked = $option->is_stock_blocked || $row->is_stock_blocked)
    @php($label = $options->count() > 1 || $option->parent_item_id !== null ? (string) $option->unit_label : '')
    <div class="{{ $loop->last ? '' : 'mb-2' }}" data-crud-field="qty.{{ $option->id }}"
        wire:key="qty-{{ $option->id }}-{{ $qty }}-{{ (int) $locked }}" x-data>
        @if ($label !== '')
            <label class="f-12 f-light d-block mb-1 text-nowrap" for="qty-{{ $option->id }}">{{ $label }}</label>
        @endif
        <div class="input-group input-group-sm flex-nowrap" style="width: 8.5rem">
            <input id="qty-{{ $option->id }}" type="number" min="0" step="1" inputmode="numeric"
                class="form-control @error('qty.'.$option->id) is-invalid @enderror"
                value="{{ $qty }}" data-stock-qty="{{ $option->id }}" data-was="{{ $qty }}"
                aria-label="Quantity of {{ $option->name }}{{ $label !== '' ? ', '.$label : '' }}" @disabled($locked)>
            @unless ($locked)
                <button type="button" class="btn btn-outline-primary"
                    x-on:click="$wire.saveQuantity({{ (int) $option->id }}, $el.previousElementSibling.value)"
                    wire:loading.attr="disabled" wire:target="saveQuantity,saveQuantities">Save</button>
            @endunless
        </div>
        @error('qty.'.$option->id)
            <div class="d-block invalid-feedback">{{ $message }}</div>
        @enderror
        @if ($locked)
            <div class="f-12 text-danger mt-1 text-nowrap"><i class="fa-solid fa-lock" aria-hidden="true"></i> Locked by ZooneOne</div>
        @endif
    </div>
@empty
    —
@endforelse
