{{-- List thumbnail for a category or super-category. Only our own stored
     paths render (CategoryImageUrl); anything else shows a dash. --}}
@php($thumb = \App\Support\CategoryImageUrl::for($row->image_path))
@if ($thumb)
    <x-viewer.thumb :src="$thumb" :small="\App\Support\CategoryImageUrl::small($row->image_path)" :title="$row->name" class="rounded border" loading="lazy"
        style="width:40px;height:40px;object-fit:cover" />
@else
    <span class="f-light">—</span>
@endif
