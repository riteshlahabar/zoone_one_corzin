{{-- The slots of the clicked date, each with the bookings standing on it. --}}
@php
    use App\Models\ProviderSlot;
    use App\Support\IstDate;
@endphp
<div class="card slot-day" tabindex="-1" x-data x-on:slot-day-opened.window="$nextTick(() => { $el.scrollIntoView({ behavior: 'smooth', block: 'start' }); $el.focus({ preventScroll: true }); })">
    <div class="card-header pb-0">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
            <h5 class="mb-1">Slots on {{ IstDate::date($day) }}, {{ $day->format('l') }}</h5>
            <div class="d-flex flex-wrap gap-2">
                @if (! $adding)
                    <button type="button" class="btn btn-outline-primary btn-sm" wire:click="startAdding"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add slot</button>
                @endif
                <button type="button" class="btn btn-outline-danger btn-sm" wire:click="askDeleteDates"><i class="fa-solid fa-trash" aria-hidden="true"></i> Delete by dates</button>
            </div>
        </div>
        <p class="f-light mb-0">Capacity is how many jobs you can run at the same time.</p>
        @if ($longServiceHint !== null)
            <p class="txt-warning mb-0 mt-1" data-long-service>{{ $longServiceHint }}</p>
        @endif
    </div>
    <div class="card-body">
        @if ($adding)
            @include('seller-booking::slots.add')
        @endif
        @include('seller-shell::slots.bulk-bar')
        <table class="table table-hover align-middle mb-0 slot-table">
            <thead class="table-light">
                <tr>
                    <th scope="col" class="slot-tick">
                        <input type="checkbox" class="form-check-input" aria-label="Select all slots" @disabled($daySlots->isEmpty())
                            x-data x-bind:checked="$wire.ticked.length > 0 && $wire.ticked.length === {{ $daySlots->count() }}"
                            x-on:change="$wire.ticked = $el.checked ? {{ $daySlots->pluck('id')->toJson() }} : []">
                        <span class="slot-tick-label">Select all</span>
                    </th>
                    <th scope="col">Time</th>
                    <th scope="col">Booked</th>
                    <th scope="col">Dates</th>
                    <th scope="col">Active</th>
                    <th scope="col" class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($daySlots as $slot)
                    @php
                        $time = ProviderSlot::clock($slot->startLabel());
                        $held = $onSlots[$slot->id];
                    @endphp
                    <tr wire:key="slot-{{ $slot->id }}">
                        <td class="slot-tick"><input type="checkbox" class="form-check-input" value="{{ $slot->id }}" wire:model="ticked" aria-label="Select {{ $time }}"></td>
                        <td class="text-nowrap">
                            <strong>{{ $time }}</strong>
                            @if ($slot->endLabel() !== null)
                                <div class="f-light">to {{ ProviderSlot::clock($slot->endLabel()) }}</div>
                            @endif
                        </td>
                        <td class="slot-booked">
                            <span @class(['badge', 'badge-light-secondary' => $held->isEmpty(), 'badge-light-primary' => $held->isNotEmpty() && $held->count() < $slot->capacity, 'badge-light-danger' => $held->count() >= $slot->capacity])>{{ $held->count() }} of {{ $slot->capacity }} booked</span>
                            @includeWhen($walkIns->has($slot->id), 'seller-booking::slots.walk-in', ['place' => $walkIns->get($slot->id)])
                            @if ($held->isNotEmpty())
                                <ul class="list-unstyled mb-0 mt-1">
                                    @foreach ($held as $booking)
                                        @include('seller-booking::slots.booking', ['runsIn' => IstDate::forInput($booking->starts_at, true) !== $day->format('Y-m-d').'T'.$slot->startLabel()])
                                    @endforeach
                                </ul>
                            @endif
                        </td>
                        <td>
                            @if ($slot->repeats())
                                <span class="badge badge-light-primary">Every {{ $slot->weekdayLabel() }}</span>
                                @if ($slot->ends_on !== null)
                                    <div class="f-light">until {{ IstDate::date(IstDate::parseDate($slot->ends_on)) }}</div>
                                @endif
                            @else
                                <span class="badge badge-light-info">This date only</span>
                            @endif
                        </td>
                        <td class="slot-switch">
                            <div class="form-check form-switch mb-0" wire:key="switch-{{ $slot->id }}-{{ $slot->is_active ? 'on' : 'off' }}">
                                <input class="form-check-input" type="checkbox" role="switch" @checked($slot->is_active)
                                    wire:click.prevent="ask('toggle', {{ $slot->id }})" aria-label="{{ $time }} {{ $slot->is_active ? 'active' : 'inactive' }}">
                            </div>
                        </td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-outline-primary btn-sm" wire:click="ask('edit', {{ $slot->id }})" title="Edit" aria-label="Edit {{ $time }}"><i class="fa-solid fa-pen" aria-hidden="true"></i></button>
                            <button type="button" class="btn btn-outline-danger btn-sm" wire:click="ask('delete', {{ $slot->id }})" title="Delete" aria-label="Delete {{ $time }}"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center f-light">No slots on this date. Customers cannot book it.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if ($offSlots->isNotEmpty())
            <p class="mb-1 mt-3"><strong>Bookings outside these slots</strong></p>
            <ul class="list-unstyled mb-0">
                @foreach ($offSlots as $booking)
                    @include('seller-booking::slots.booking', ['runsIn' => true])
                @endforeach
            </ul>
        @endif
    </div>
</div>
