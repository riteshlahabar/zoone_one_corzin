{{-- Column::view('image_path', …): an item's 40px thumbnail, in both panels. --}}
@php($photo = \App\Support\ItemPhotoUrl::forItem($row))
@if ($photo)
    <x-viewer.thumb :src="$photo" :title="$row->name" width="40" height="40" class="rounded object-fit-cover" loading="lazy" />
@else
    <span class="f-light">—</span>
@endif
