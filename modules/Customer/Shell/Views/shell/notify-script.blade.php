@push('scripts')
    <script>
        /* The server says what happened; chrome.js owns the toast element and
           notify(). Livewire dispatches on the component root with bubbles:true,
           so listening on document catches it. */
        document.addEventListener('cart-notify', function (event) {
            if (event.detail && event.detail.message) {
                window.notify(event.detail.message);
            }
        });
    </script>
@endpush
