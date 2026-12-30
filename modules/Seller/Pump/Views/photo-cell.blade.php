{{-- One photo of the pump. Expects: $row (PumpPhoto) --}}
@php($photo = \App\Support\ItemPhotoUrl::for($row->path))
@if ($photo)
    <x-viewer.thumb :src="$photo" :small="\App\Support\ItemPhotoUrl::small($row->path)" title="Photo" width="96" height="64" class="rounded object-fit-cover" loading="lazy" />
@else
    <span class="f-light">—</span>
@endif
