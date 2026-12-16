{{-- The shared picture and PDF popup. Once per layout, with zooneone-viewer.css in its <head>. --}}
@foreach (['assets/js/zooneone-viewer-picture.js', 'assets/js/zooneone-viewer.js'] as $script)
    <script src="{{ asset($script) }}?v={{ filemtime(public_path($script)) }}"></script>
@endforeach
