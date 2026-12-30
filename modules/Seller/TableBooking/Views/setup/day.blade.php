{{-- The slots of the clicked date. Expects $day, $dayClosed, $daySlots, $dayBooked. --}}
<div class="card">
    <div class="card-header pb-0">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
            <h5 class="mb-1">Slots on {{ \App\Support\IstDate::date($day) }}, {{ $day->format('l') }}</h5>
            <button type="button" class="btn btn-outline-danger btn-sm" wire:click="askDeleteDates"><i class="fa-solid fa-trash" aria-hidden="true"></i> Delete by dates</button>
        </div>
        <p class="f-light mb-0">Tables is how many tables customers can book in the slot.</p>
    </div>
    <div class="card-body">
        @if ($dayClosed)
            <div class="alert alert-light-warning" role="status">This is a closed date: customers cannot book a table on it.</div>
        @endif
        @include('seller-shell::slots.bulk-bar')
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="slot-tick">
                            <input type="checkbox" class="form-check-input" aria-label="Select all slots" @disabled($daySlots->isEmpty())
                                x-data x-bind:checked="$wire.ticked.length > 0 && $wire.ticked.length === {{ $daySlots->count() }}"
                                x-on:change="$wire.ticked = $el.checked ? {{ $daySlots->pluck('id')->toJson() }} : []">
                        </th>
                        <th scope="col">Time</th>
                        <th scope="col">Tables</th>
                        <th scope="col">Booked</th>
                        <th scope="col">Dates</th>
                        <th scope="col">Active</th>
                        <th scope="col" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daySlots as $slot)
                        @php($booked = $dayBooked[$slot->startLabel()] ?? 0)
                        <tr wire:key="slot-{{ $slot->id }}">
                            <td class="slot-tick"><input type="checkbox" class="form-check-input" value="{{ $slot->id }}" wire:model="ticked" aria-label="Select {{ $slot->rangeLabel() }}"></td>
                            <td class="text-nowrap">{{ $slot->rangeLabel() }}</td>
                            <td>{{ $slot->tables }}</td>
                            <td>
                                @if ($booked >= $slot->tables)
                                    <span class="badge badge-light-danger">Full · {{ $booked }}</span>
                                @else
                                    {{ $booked }}
                                @endif
                            </td>
                            <td>
                                @if ($slot->repeats())
                                    <span class="badge badge-light-primary">Every {{ $slot->weekdayLabel() }}</span>
                                    @if ($slot->ends_on !== null)
                                        <div class="f-light">until {{ \App\Support\IstDate::date(\App\Support\IstDate::parseDate((string) $slot->ends_on)) }}</div>
                                    @endif
                                @else
                                    <span class="badge badge-light-info">This date only</span>
                                @endif
                            </td>
                            <td>
                                <div class="form-check form-switch mb-0" wire:key="switch-{{ $slot->id }}-{{ $slot->is_active ? 'on' : 'off' }}">
                                    <input class="form-check-input" type="checkbox" role="switch" @checked($slot->is_active)
                                        wire:click.prevent="ask('toggle', {{ $slot->id }})" aria-label="{{ $slot->rangeLabel() }} {{ $slot->is_active ? 'active' : 'inactive' }}">
                                </div>
                            </td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-outline-primary btn-sm" wire:click="ask('edit', {{ $slot->id }})" title="Edit" aria-label="Edit {{ $slot->rangeLabel() }}"><i class="fa-solid fa-pen" aria-hidden="true"></i></button>
                                <button type="button" class="btn btn-outline-danger btn-sm" wire:click="ask('delete', {{ $slot->id }})" title="Delete" aria-label="Delete {{ $slot->rangeLabel() }}"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center f-light">No slots on this date. Customers cannot book it.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
