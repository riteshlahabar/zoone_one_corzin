{{-- A table seen from above: a chair at each end from two seats up, the rest along
     the long sides. The table stops growing at 7 chairs a side; more of them draw
     narrower. The seller's Table view and the customer's booking page colour it
     through .tview-chair, .tview-top and text. --}}
@props(['table'])
@php
    $ends = $table->seats > 1 ? 2 : 1;
    $up = intdiv($table->seats - $ends + 1, 2);
    $down = $table->seats - $ends - $up;
    $width = min(140, max(58, $up * 34 + 14));
    $left = (180 - $width) / 2;
    $chair = fn (float $x, float $y, float $long = 22, int $turn = 0): array => compact('x', 'y', 'long', 'turn');
    $side = fn (int $count, float $y): array => array_map(
        fn (int $i): array => $chair(round($left + $width * ($i + .5) / $count, 1), $y, round(min(22, $width / $count * .72), 1)),
        $count > 0 ? range(0, $count - 1) : [],
    );
    $chairs = [...$side($up, 21), ...$side($down, 91), $chair($left - 10, 56, turn: 90), ...($ends > 1 ? [$chair($left + $width + 10, 56, turn: 90)] : [])];
    // The name shrinks to fit the table, then is cut; the whole of it stands below the drawing.
    $size = max(11, min(18, ($width - 12) / (max(1, mb_strlen($table->name)) * .62)));
    $name = \Illuminate\Support\Str::limit($table->name, max(3, (int) (($width - 18) / ($size * .62))), '…');
@endphp
<svg {{ $attributes->class('tview-art') }} viewBox="0 0 180 112" role="img" aria-label="Table with {{ $table->seats }} {{ $table->seats === 1 ? 'chair' : 'chairs' }}">
    @foreach ($chairs as $c)
        <rect class="tview-chair" x="{{ $c['x'] - $c['long'] / 2 }}" y="{{ $c['y'] - 7 }}" width="{{ $c['long'] }}" height="14" rx="{{ min(5, $c['long'] / 2) }}" @if ($c['turn']) transform="rotate({{ $c['turn'] }} {{ $c['x'] }} {{ $c['y'] }})" @endif />
    @endforeach
    <rect class="tview-top" x="{{ $left }}" y="31" width="{{ $width }}" height="50" rx="{{ $table->seats < 3 ? 25 : 10 }}" />
    <text x="90" y="{{ 56 + $size / 3 }}" text-anchor="middle" font-size="{{ round($size, 1) }}">{{ $name }}</text>
</svg>
