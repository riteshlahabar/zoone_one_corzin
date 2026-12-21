{{-- Dates of the form that already have slots. Expects $taken and $freeDates. --}}
<div class="alert alert-light-warning mt-3 mb-0 text-dark" role="status">
    @if (count($taken) === 1)
        <p class="mb-1">You already created slots for {{ $taken[0]->label() }}. Edit {{ $taken[0]->weekly ? 'those slots' : 'that date' }} instead.</p>
    @else
        <p class="mb-1">You already created slots for these dates. Edit them instead:</p>
    @endif
    <ul class="list-unstyled mb-0">
        @foreach (array_slice($taken, 0, \App\Booking\TakenDates::NAMED) as $one)
            <li wire:key="taken-{{ $one->date->format('Y-m-d') }}">
                @if (count($taken) > 1){{ ucfirst($one->label()) }}@endif
                <button type="button" class="btn btn-link p-0 align-baseline" wire:click="openDate('{{ $one->date->format('Y-m-d') }}')">Edit<span class="visually-hidden"> the slots of {{ \App\Support\IstDate::date($one->date) }}</span></button>
            </li>
        @endforeach
        @if (count($taken) > \App\Booking\TakenDates::NAMED)
            <li>and {{ count($taken) - \App\Booking\TakenDates::NAMED }} more</li>
        @endif
    </ul>
    <p class="mb-0 mt-1">{{ $freeDates === [] ? 'No new slots can be made with these dates.' : 'New slots are made for the other '.(($form['weekly'] ?? false) ? 'days of the week' : 'dates').' only.' }}</p>
</div>
