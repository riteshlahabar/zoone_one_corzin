{{-- The slots of the clicked date. --}}
<div class="card">
    <div class="card-header pb-0">
        <h5 class="mb-1">Slots on {{ \App\Support\IstDate::date($day) }}, {{ $day->format('l') }}</h5>
        <p class="f-light mb-0">Capacity is how many jobs you can run at the same time.</p>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Start time</th>
                        <th scope="col">Capacity</th>
                        <th scope="col">Dates</th>
                        <th scope="col">Active</th>
                        <th scope="col" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daySlots as $slot)
                        <tr wire:key="slot-{{ $slot->id }}">
                            <td>{{ $slot->startLabel() }}</td>
                            <td>{{ $slot->capacity }}</td>
                            <td>
                                @if ($slot->repeats())
                                    <span class="badge badge-light-primary">Every {{ $slot->weekdayLabel() }}</span>
                                    @if ($slot->ends_on !== null)
                                        <div class="f-light">until {{ \App\Support\IstDate::date(\App\Support\IstDate::parseDate($slot->ends_on)) }}</div>
                                    @endif
                                @else
                                    <span class="badge badge-light-info">This date only</span>
                                @endif
                            </td>
                            <td>
                                <div class="form-check form-switch mb-0" wire:key="switch-{{ $slot->id }}-{{ $slot->is_active ? 'on' : 'off' }}">
                                    <input class="form-check-input" type="checkbox" role="switch" @checked($slot->is_active)
                                        wire:click.prevent="ask('toggle', {{ $slot->id }})" aria-label="{{ $slot->startLabel() }} {{ $slot->is_active ? 'active' : 'inactive' }}">
                                </div>
                            </td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-outline-primary btn-sm" wire:click="ask('edit', {{ $slot->id }})" title="Edit" aria-label="Edit {{ $slot->startLabel() }}"><i class="fa-solid fa-pen" aria-hidden="true"></i></button>
                                <button type="button" class="btn btn-outline-danger btn-sm" wire:click="ask('delete', {{ $slot->id }})" title="Delete" aria-label="Delete {{ $slot->startLabel() }}"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center f-light">No slots on this date. Customers cannot book it.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
