{{-- Where the booking is. Expects: $at (the step it is on, 4 = all done), $last (the third step's words), $refused --}}
<div class="progress">
    @foreach (['Choose room', 'Review & pay', $last] as $i => $label)
        @php($n = $i + 1)
        @php($no = $refused && $n === 3)
        @if ($n > 1)<div class="pline"></div>@endif
        <div @class(['pstep', 'no' => $no, 'past' => ! $no && $n < $at, 'active' => ! $no && $n === $at]) @if ($n === $at) aria-current="step" @endif>
            <span class="pnum" aria-hidden="true">{!! $no ? '&times;' : ($n < $at ? '&check;' : $n) !!}</span>
            <strong>{{ $label }}</strong>
        </div>
    @endforeach
</div>
