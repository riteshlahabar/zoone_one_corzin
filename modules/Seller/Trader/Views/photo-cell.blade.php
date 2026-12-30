{{-- The photo of one product. Expects: $row (TraderProduct) --}}
@if ($row->photoUrl() !== null)
    <x-viewer.thumb :src="$row->photoUrl()" :small="$row->smallPhotoUrl()" :title="$row->name" width="64" height="44" class="rounded object-fit-cover" loading="lazy" />
@else
    <span class="f-light">—</span>
@endif
