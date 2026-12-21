{{-- The main photo in the places list. Expects: $row (App\Models\Place) --}}
<x-viewer.thumb :src="\App\Support\PlacePhotoUrl::orPlaceholder($row->image_path)" :title="$row->name" class="rounded border"
    style="width:64px;height:48px;object-fit:cover" />
