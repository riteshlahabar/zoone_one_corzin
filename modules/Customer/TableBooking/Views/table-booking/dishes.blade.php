{{-- The dishes to order with the table: name, price, − plates +. Expects: $menu, $plates, $foodTotal, $offered --}}
<div class="field" data-field="dishes">
    <span class="fieldname" id="dishesLabel">Dishes <span class="req">*</span></span>
    @if ($menu->isEmpty())
        <p class="notice">This restaurant has no dishes to order right now. {{ count($offered) > 1 ? 'Choose table only.' : 'Please choose another time.' }}</p>
    @else
        <ul class="dishes" aria-labelledby="dishesLabel">
            @foreach ($menu as $item)
                @php($count = (int) ($plates[$item->id] ?? 0))
                <li wire:key="dish-{{ $item->id }}" @class(['picked' => $count > 0])>
                    <span class="dishname">{{ \App\TableBooking\TableDish::nameOf($item) }}@if ($item->orderCap() !== null)<br><small>Limit {{ $item->orderCap() }} per order</small>@endif</span>
                    <span class="dishprice">{{ $item->price()->format() }}</span>
                    <span class="plates">
                        <button type="button" wire:click="removePlate({{ $item->id }})" @disabled($count === 0) aria-label="One plate fewer of {{ $item->name }}">&minus;</button>
                        <b aria-live="polite" aria-label="Plates of {{ $item->name }}">{{ $count }}</b>
                        <button type="button" wire:click="addPlate({{ $item->id }})" @disabled($count >= \App\Support\OrderQuantityLimit::for($item)) aria-label="One more plate of {{ $item->name }}">+</button>
                    </span>
                </li>
            @endforeach
        </ul>
        <p class="foodtotal">Food total <b data-food-total>{{ $foodTotal->format() }}</b></p>
    @endif
    @error('dishes')<span class="field-error" role="alert">{{ $message }}</span>@enderror
</div>
