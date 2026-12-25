{{-- The cover photo of one room type. Expects: $row (LodgingRoomType) --}}
@php($photo = \App\Support\ItemPhotoUrl::for($row->cover_photo))
@if ($photo)
    <x-viewer.thumb :src="$photo" :small="\App\Support\ItemPhotoUrl::small($row->cover_photo)" :title="$row->name" width="64" height="44" class="rounded object-fit-cover" loading="lazy" />
@else
    <span class="f-light">—</span>
@endif
