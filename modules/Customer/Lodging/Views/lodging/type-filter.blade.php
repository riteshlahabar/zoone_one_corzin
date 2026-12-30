{{-- Shows all available room types, or one of them (FiltersRoomTypes). Expects: $free, $onlyType. CSS: book-css --}}
<div class="typefilter" role="group" aria-label="Show room type">
    @foreach (['' => 'All'] + $free->mapWithKeys(fn ($found): array => [(string) $found->type->id => $found->type->name])->all() as $id => $name)
        <button type="button" wire:key="type-{{ $id }}" aria-pressed="{{ (string) $id === $onlyType ? 'true' : 'false' }}"
            wire:click="showType('{{ $id }}')" wire:loading.attr="disabled" wire:target="showType">{{ $name }}</button>
    @endforeach
</div>
