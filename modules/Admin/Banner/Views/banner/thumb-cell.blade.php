{{-- Home banner list → thumbnail. --}}
<img src="{{ $row->imageUrl() }}" alt="{{ $row->title ?: 'Banner '.$row->id }}" loading="lazy"
    class="rounded border" style="width:72px;height:54px;object-fit:cover">
