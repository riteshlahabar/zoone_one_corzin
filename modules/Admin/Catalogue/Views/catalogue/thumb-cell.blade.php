@php($photo = \App\Support\ItemPhotoUrl::for($row->image_path))
@if ($photo)
    <img src="{{ $photo }}" alt="{{ $row->name }}" width="40" height="40" class="rounded object-fit-cover">
@else
    <span class="f-light">—</span>
@endif
