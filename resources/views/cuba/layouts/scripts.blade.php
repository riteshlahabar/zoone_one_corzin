{{-- jQuery first: every Cuba widget depends on it. --}}
<script src="{{ asset('assets/js/jquery.min.js') }}"></script>
<script src="{{ asset('assets/js/bootstrap/bootstrap.bundle.min.js') }}"></script>
{{-- feather icons --}}
<script src="{{ asset('assets/js/icons/feather-icon/feather.min.js') }}"></script>
<script src="{{ asset('assets/js/icons/feather-icon/feather-icon.js') }}"></script>
{{-- scrollbar --}}
<script src="{{ asset('assets/js/scrollbar/simplebar.min.js') }}"></script>
<script src="{{ asset('assets/js/scrollbar/custom.js') }}"></script>
{{-- sidebar --}}
<script src="{{ asset('assets/js/config.js') }}"></script>
<script src="{{ asset('assets/js/sidebar-menu.js') }}"></script>
{{-- keeps the right menu open on edit/detail screens Cuba cannot match by URL --}}
<script src="{{ asset('assets/js/zooneone-sidebar.js') }}?v={{ filemtime(public_path('assets/js/zooneone-sidebar.js')) }}"></script>
<script src="{{ asset('assets/js/sidebar-pin.js') }}"></script>
{{-- theme --}}
<script src="{{ asset('assets/js/script.js') }}"></script>
{{-- Cuba's theme customizer is NOT loaded. It injected two floating buttons
     at the bottom corner — layout and settings — that let anyone repaint the
     panel from the browser. The panel has one look, set in code. --}}
{{-- Makes large photos smaller before they are sent; the server checks and reduces them again. --}}
<script src="{{ asset('assets/js/zooneone-picture-shrink.js') }}?v={{ filemtime(public_path('assets/js/zooneone-picture-shrink.js')) }}"></script>
{{-- CRUD kit: first-invalid-field focus, confirm modal, re-init after Livewire swaps --}}
<script src="{{ asset('assets/js/zooneone-crud.js') }}?v={{ filemtime(public_path('assets/js/zooneone-crud.js')) }}"></script>
