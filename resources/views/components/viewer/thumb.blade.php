{{-- A picture that opens in the shared popup (public/assets/js/zooneone-viewer.js).
     src: the picture, also the link's address. small: its small copy, shown in its place. title: the popup's heading.
     group: pictures sharing it get previous / next. linkClass: for the link.
     Every other attribute goes on the <img>. --}}
@props(['src', 'title', 'small' => null, 'group' => null, 'linkClass' => null])
<a href="{{ $src }}" class="{{ trim('zv-thumb '.$linkClass) }}" draggable="false" aria-label="View {{ $title }}"
    data-viewer="{{ $title }}" @if ($group) data-viewer-group="{{ $group }}" @endif><img src="{{ $small ?? $src }}" {{ $attributes->merge(['alt' => $title]) }} draggable="false"></a>
