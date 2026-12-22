{{--
    One cart line. $line is an App\Pricing\Data\PricedLine, so the unit price
    and the line total on screen are the catalog's answer from this render —
    nothing here is read from the cart row. The quantity and the tick are the
    only values posted back.
--}}
@php($lineId = $line->cartLineId)
@php($max = \App\Models\CartLine::MAX_QUANTITY)
@php($typed = (int) ($quantities[$lineId] ?? $line->quantity))
<div @class(['item', 'gone' => !$line->isAvailable(), 'unpicked' => !$line->selected]) wire:key="line-{{ $lineId }}">
    {{-- The tick: only ticked lines go to checkout; the rest stay here. Keyed
         on its state so a change from "select all" always redraws it. --}}
    <label class="pick">
        <input type="checkbox" wire:key="pick-line-{{ $lineId }}-{{ (int) $line->selected }}"
            @checked($line->selected) wire:click="pickLine({{ $lineId }}, $event.target.checked)"
            aria-label="Buy {{ $line->item->name }} in this order">
    </label>
    {{-- The item's photo (http(s) or our own upload, via ItemPhotoUrl; a
         variant borrows its product's), else the neutral placeholder. --}}
    @php($photo = \App\Support\ItemPhotoUrl::smallForItem($line->item))
    {{-- A variant (5 kg, 2 L…) is a child row with no page of its own: its
         product's /i/{id} is the page, so link the parent when there is one. --}}
    @php($itemUrl = route('customer.item', ['id' => $line->item->parent_item_id ?? $line->item->id]))
    <a href="{{ $itemUrl }}" tabindex="-1" aria-hidden="true">
        <img class="productimg" src="{{ $photo ?? asset('assets/customer/placeholder.svg') }}" alt="" loading="lazy">
    </a>

    <div class="iteminfo">
        <h3>
            <a href="{{ $itemUrl }}">{{ $line->item->name }}</a>
        </h3>
        <p>
            {{ $line->item->unit_label }}
            @if (filled($line->item->sku))
                &middot; {{ $line->item->sku }}
            @endif
        </p>

        @if ($line->isAvailable())
            <span class="stock">&bull; {{ $line->item->businessType() === \App\Enums\BusinessType::Food ? 'Available' : 'In stock' }}</span>
        @else
            <span class="stock out">&bull; {{ $line->unavailableReason }}</span>
        @endif

        <div class="price">{{ $line->unitPrice->format() }}</div>

        <div class="itemcontrols">
            <div class="field qtyfield" data-field="quantities.{{ $lineId }}">
                <label for="qty-{{ $lineId }}">Qty<span class="req">*</span></label>
                <div class="qty">
                    <button type="button" wire:click="stepDown({{ $lineId }})" @disabled($typed <= 1)
                        aria-label="One fewer {{ $line->item->name }}">&minus;</button>
                    <input id="qty-{{ $lineId }}" type="number" inputmode="numeric" min="1" max="{{ $max }}"
                        step="1" wire:model.blur="quantities.{{ $lineId }}"
                        aria-label="Quantity of {{ $line->item->name }}">
                    <button type="button" wire:click="stepUp({{ $lineId }})" @disabled($typed >= $max)
                        aria-label="One more {{ $line->item->name }}">+</button>
                </div>
                @error('quantities.' . $lineId)
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <button type="button" class="actionlink" wire:click="removeLine({{ $lineId }})">Remove</button>
        </div>
    </div>

    <div class="itemtotal">{{ $line->lineTotal->format() }}</div>
</div>
