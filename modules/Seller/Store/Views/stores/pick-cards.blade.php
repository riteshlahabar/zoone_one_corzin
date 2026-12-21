{{-- One small card per store, above the table: a click makes it the store the panel works on
     (StoreList::selectStore). A store that cannot be managed is disabled and says why. --}}
<div class="storepick-grid" role="group" aria-label="Choose the store to work on">
    @foreach ($rows as $row)
        @php
            $store = $row['store'];
            $selected = (int) $store->id === $currentId;
        @endphp
        <button type="button" class="card statcard tone-primary storepick" wire:key="pick-{{ $store->id }}"
            wire:click="selectStore({{ $store->id }})" aria-pressed="{{ $selected ? 'true' : 'false' }}"
            title="{{ $store->store_name }}" @disabled($row['blocked'] !== null)>
            @if ($store->logoUrl())
                <img class="staticon object-fit-cover" src="{{ $store->smallLogoUrl() }}" alt="" width="36" height="36">
            @else
                <span class="staticon"><i class="fa-solid fa-store" aria-hidden="true"></i></span>
            @endif
            <span class="statbody">
                <span class="storepick-name">{{ $store->store_name }}</span>
                @if ($row['blocked'] !== null)
                    <span class="stathint">Cannot be managed: {{ $row['blocked'] }}</span>
                @endif
            </span>
            @if ($selected)
                <i class="fa-solid fa-circle-check storepick-tick" aria-hidden="true"></i>
            @endif
        </button>
    @endforeach
</div>
