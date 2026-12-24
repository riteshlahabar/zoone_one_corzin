{{-- One row per table, one column per slot of today. A free slot is an empty tick
     box: ticked, the table is taken by a walk-in. Expects $day (TableDay). --}}
@php
    use App\Enums\TableSlotState;

    // On a phone the name column is as narrow as the longest word of the names allows.
    $longest = $day->tables->flatMap(fn ($table): array => explode(' ', $table->name))->max(fn (string $word): int => mb_strlen($word));
@endphp
<div class="card">
    <div class="card-header">
        <h5 class="mb-1">Today, {{ \App\Support\IstDate::date($day->now) }}</h5>
        @if ($day->slots->isNotEmpty())
            <p class="f-light mb-0">Walk-in guest? Tick a free slot. Untick it to make it free again.</p>
        @endif
    </div>
    @if ($day->slots->isEmpty())
        <div class="card-body panel-empty">
            <p class="mb-3">No time slots today.</p>
            <a class="btn btn-primary" href="{{ route('seller.table-booking.setup') }}" wire:navigate>Create slots</a>
        </div>
    @else
        {{-- A long day opens at the slot that is running or comes next, not at the ones that are over. --}}
        <div class="tview-scroll table-responsive" x-data
            x-init="$nextTick(() => {
                const next = $el.querySelector('thead th:not(.tview-name, .is-over)');
                if (next) $el.scrollLeft = next.getBoundingClientRect().left - $el.querySelector('.tview-name').getBoundingClientRect().right - parseFloat(getComputedStyle($el.querySelector('table')).borderSpacing);
            })">
            @if ($day->closedDate)
                <div class="alert alert-light-warning m-2" role="status">Today is a closed date, so no table can be booked.</div>
            @endif
            <table class="tview-grid" style="--slots: {{ $day->slots->count() }}; --name: {{ $longest > 5 ? 74 : 46 }}px">
                <thead>
                    <tr>
                        <th scope="col" class="tview-name">Table</th>
                        @foreach ($day->slots as $slot)
                            <th scope="col" @class(['is-now' => $slot->now, 'is-over' => $slot->over]) wire:key="head-{{ $slot->key() }}">
                                {{ $slot->startLabel() }}
                                <small class="tview-to">to {{ $slot->endLabel() }}</small>
                                @if ($slot->over || $slot->now)<small>{{ $slot->now ? 'Now' : 'Over' }}</small>@endif
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($day->tables as $table)
                        <tr wire:key="row-{{ $table->id }}">
                            <th scope="row"><span title="{{ $table->name }}">{{ $table->name }}</span><small>{{ $table->seats }} {{ $table->seats === 1 ? 'seat' : 'seats' }}</small></th>
                            @foreach ($day->slots as $slot)
                                @php($state = $day->state($table, $slot))
                                <td wire:key="cell-{{ $table->id }}-{{ $slot->key() }}">
                                    @if ($slot->over)
                                        <span class="tview-slot is-over">
                                            @if (in_array($state, [TableSlotState::Booked, TableSlotState::WalkIn], true))
                                                <i class="fa-solid {{ $state->icon() }}" aria-hidden="true"></i>{{ $state->label() }}
                                            @else
                                                Over
                                            @endif
                                        </span>
                                    @elseif (in_array($state, [TableSlotState::Booked, TableSlotState::Closed], true))
                                        <span @class(['tview-slot', 'is-booked' => $state === TableSlotState::Booked, 'is-closed' => $state === TableSlotState::Closed])>
                                            <i class="fa-solid {{ $state->icon() }}" aria-hidden="true"></i>{{ $state->label() }}
                                        </span>
                                    @else
                                        @php($seated = $state === TableSlotState::WalkIn)
                                        @php($call = "walkIn({$table->id}, '{$slot->key()}', ".($seated ? 'false' : 'true').')')
                                        <label @class(['tview-slot', 'is-free' => ! $seated, 'is-walkin' => $seated]) wire:key="tick-{{ $table->id }}-{{ $slot->key() }}-{{ $seated ? 'on' : 'off' }}">
                                            <input type="checkbox" id="slot-{{ $table->id }}-{{ $slot->key() }}" @checked($seated)
                                                wire:click.prevent="{{ $call }}" wire:loading.attr="disabled" wire:target="{{ $call }}"
                                                aria-label="{{ $table->name }}, {{ $slot->startLabel() }} to {{ $slot->endLabel() }}, walk-in">
                                            <span class="tview-box">@if ($seated)<i class="fa-solid fa-check" aria-hidden="true"></i>@endif</span>
                                            @if ($seated)<i class="fa-solid {{ $state->icon() }} tview-walk" aria-hidden="true"></i>@endif
                                            <span>{{ $state->label() }}</span>
                                        </label>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
