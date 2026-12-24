{{-- Every table drawn with its chairs, as it is now, with its open/closed switch
     (the table's own Active switch). Expects $day (TableDay). --}}
@php($slotNow = $day->slotNow())
<div class="card">
    <div class="card-header">
        <h5 class="mb-1">Tables now, {{ $slotNow === null ? \App\Support\IstDate::time($day->now) : $slotNow->startLabel().' – '.$slotNow->endLabel() }}</h5>
        <p class="f-light mb-0">Switch a table off and customers cannot book it. Bookings it already has stay.</p>
    </div>
    <ul class="tview-tables">
        @foreach ($day->tables as $table)
            @php($state = $day->stateNow($table))
            @php($title = str_starts_with(mb_strtolower($table->name), 'table') ? $table->name : 'Table '.$table->name)
            <li wire:key="table-{{ $table->id }}">
                @include('seller-tablebooking::view.art')
                <h6>{{ $title }}</h6>
                <p>{{ $table->seats }} {{ $table->seats === 1 ? 'seat' : 'seats' }} · {{ $table->area->label() }}</p>
                <span class="badge badge-light-{{ $state->colour() }}"><i class="fa-solid {{ $state->icon() }}" aria-hidden="true"></i>
                    {{ $state->label() }}{{ $state === \App\Enums\TableSlotState::Closed ? '' : ' now' }}</span>
                <label class="tview-switch form-switch" wire:key="switch-{{ $table->id }}-{{ $table->is_active ? 'on' : 'off' }}">
                    @php($call = "switchTable({$table->id}, ".($table->is_active ? 'false' : 'true').')')
                    <input class="form-check-input" type="checkbox" role="switch" id="switch-{{ $table->id }}" @checked($table->is_active)
                        wire:click.prevent="{{ $call }}" wire:loading.attr="disabled" wire:target="{{ $call }}" aria-label="{{ $title }} open for booking">
                    <span>{{ $table->is_active ? 'Open' : 'Closed' }}</span>
                </label>
            </li>
        @endforeach
    </ul>
</div>
