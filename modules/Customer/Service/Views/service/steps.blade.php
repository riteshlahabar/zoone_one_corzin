{{-- The four-step progress bar of the booking designs. Expects: $active (1–4) --}}
<div class="progress">
    @foreach (['Service details', 'Provider', 'Date & time', 'Confirm'] as $i => $label)
        @php($n = $i + 1)
        @if ($n > 1) <div class="pline"></div> @endif
        <div class="pstep {{ $n < $active ? 'done' : ($n === $active ? 'active' : '') }}">
            <span class="pnum">{!! $n < $active ? '&check;' : $n !!}</span>
            <div><strong>{{ $label }}</strong></div>
        </div>
    @endforeach
</div>
