{{-- The standard Indian food mark: a coloured dot in a square of the same
     colour. `$foodType` is an App\Enums\FoodType or its value; "not
     applicable" (or anything unknown) draws nothing. --}}
@php
    $mark = $foodType instanceof \App\Enums\FoodType ? $foodType : \App\Enums\FoodType::tryFrom((string) $foodType);
@endphp
@if ($mark?->hasMark())
    <span class="food-dot" title="{{ $mark->label() }}" role="img" aria-label="{{ $mark->label() }}"
        style="display:inline-flex;align-items:center;justify-content:center;width:16px;height:16px;border:1.5px solid {{ $mark->colour() }};border-radius:3px;background:#fff;vertical-align:middle;flex:none">
        <span style="width:8px;height:8px;border-radius:50%;background:{{ $mark->colour() }}"></span>
    </span>
@endif
