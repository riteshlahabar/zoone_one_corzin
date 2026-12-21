{{-- Loads the script of <x-map.google> once per page, and not at all without a key. --}}
@once
    @if (trim((string) config('places.google.key')) !== '')
        @push('scripts')
            <script src="{{ asset('assets/js/zooneone-map.js') }}?v={{ filemtime(public_path('assets/js/zooneone-map.js')) }}" data-navigate-once></script>
        @endpush
    @endif
@endonce
