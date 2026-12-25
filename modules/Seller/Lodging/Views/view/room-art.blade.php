{{-- A room seen from above: its bed, with one pillow for each guest (8 at most).
     Expects $name, $guests, $tone (a .tone-* of zooneone-panel.css). --}}
@php
    $pillows = max(1, min(8, $guests));
    $width = max(62, $pillows * 17 + 10);
    $left = (180 - $width) / 2;
    $step = ($width - 10) / $pillows;
    // The name shrinks to fit the bed, then is cut; the whole of it stands below the drawing.
    $size = max(11, min(20, ($width - 10) / (max(1, mb_strlen($name)) * .62)));
    $short = \Illuminate\Support\Str::limit($name, max(3, (int) (($width - 10) / ($size * .62))), '…');
@endphp
<svg class="rview-art tone-{{ $tone }}" viewBox="0 0 180 112" role="img" aria-label="Bed for {{ $guests }} {{ Str::plural('guest', $guests) }}">
    <rect class="rview-wall" x="8" y="5" width="164" height="102" rx="9" />
    <path class="rview-door" d="M146 107V88q18 0 20 19" />
    <rect class="rview-bed" x="{{ $left }}" y="14" width="{{ $width }}" height="76" rx="9" />
    @for ($i = 0; $i < $pillows; $i++)
        <rect class="rview-pillow" x="{{ round($left + 6.5 + $i * $step, 1) }}" y="19" width="{{ round($step - 3, 1) }}" height="13" rx="5" />
    @endfor
    <path class="rview-cover" d="M{{ $left + 1.2 }} 38h{{ $width - 2.4 }}v43q0 8-8 8h-{{ $width - 18.4 }}q-8 0-8-8z" />
    <text x="90" y="{{ round(64 + $size / 3, 1) }}" text-anchor="middle" font-size="{{ round($size, 1) }}">{{ $short }}</text>
</svg>
