{{--
    The step strip. Every value comes from DerivesStatusTrail::statusTrail(),
    which reads the order's status events — the view decides nothing about
    where an order has got to. Reached steps carry their dd/mm/yyyy hh:mm AM/PM IST
    time; unreached steps stay grey; a stop step (rejected, cancelled,
    refunded) carries its own time, and its reason in the note below.

    Expects: $trail, $stopped, $headline
--}}
<div class="timeline" style="--steps: {{ count($trail) }}">
    @foreach ($trail as $step)
        <div class="milestone {{ $step['state'] }}" wire:key="step-{{ $loop->index }}">
            <div class="dot">{{ $step['step'] }}</div>
            <b>{{ $step['label'] }}</b>
            <small>
                @switch($step['state'])
                    @case('current') In progress @break
                    @case('') Pending @break
                    @default {{ $step['time'] ?: 'Done' }}
                @endswitch
            </small>
        </div>
    @endforeach
</div>

@if ($stopped)
    <div class="note">
        <b>{{ $headline }}.</b>
        @foreach ($trail as $step)
            @continue($step['state'] !== 'stopped')
            <br>{{ $step['label'] }}@if ($step['time']) &middot; {{ $step['time'] }} IST @endif
            @if ($step['reason']) &middot; {{ $step['reason'] }} @endif
        @endforeach
    </div>
@endif
