{{-- One table: its drawing, name, seats, area and state in words.
     Expects: $choice (TableChoice), $look (free, picked, booked, closed or small) --}}
<x-dining.table-art :table="$choice->table" class="t-{{ $look }}" aria-hidden="true" />
<strong>{{ $choice->table->title() }}</strong>
<small>{{ $choice->table->seats }} {{ $choice->table->seats === 1 ? 'seat' : 'seats' }} · {{ $choice->table->area->label() }}</small>
<span class="state t-{{ $look }}">
    <svg viewBox="0 0 16 16" aria-hidden="true">
        @switch($look)
            @case('booked')<path fill="currentColor" fill-rule="evenodd" d="M4.5 0a1 1 0 0 1 1 1v1h5V1a1 1 0 1 1 2 0v1H13a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h.5V1a1 1 0 0 1 1-1ZM3 6v8h10V6H3Zm8.6 2.3-4 4a.8.8 0 0 1-1.1 0L4.6 10.4a.8.8 0 1 1 1.1-1.1L7 10.6l3.5-3.4a.8.8 0 1 1 1.1 1.1Z"/>@break
            @case('closed')<path fill="none" stroke="currentColor" stroke-width="2" d="M8 1.5a6.5 6.5 0 1 0 0 13 6.5 6.5 0 0 0 0-13ZM3.5 12.5l9-9"/>@break
            @case('small')<path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M3 8h10"/>@break
            @default<path fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" d="M2.5 8.5 6.3 12.3 13.5 4.6"/>
        @endswitch
    </svg>
    {{ $look === 'picked' ? 'Selected' : $choice->state->label() }}
</span>
