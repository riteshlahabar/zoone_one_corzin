{{-- Photos that open large. Expects: $urls (cover first), $group, $title --}}
@if ($urls === [])
    <p class="f-light mb-0">No photo.</p>
@else
    <div class="d-flex flex-wrap gap-2">
        @foreach ($urls as $url)
            <div class="position-relative">
                <x-viewer.thumb :src="$url" :title="$title.', photo '.$loop->iteration" :group="$group" class="rounded border"
                    style="height: 110px; width: 110px; object-fit: cover" />
                @if ($loop->first)<span class="badge badge-primary position-absolute top-0 start-0 m-1">Cover</span>@endif
            </div>
        @endforeach
    </div>
@endif
