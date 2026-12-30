{{-- CSS for engagement.open-reviews and its form, included by the page whether or not its tab is open. --}}
@include('customer::engagement.reviews-styles')
@include('customer::catalog.reviews-styles')
@push('styles')
    <style>
        .rv-panelhead{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:14px}
        .rv-panelhead h3{margin:0}
        @include('customer::service.pager-css', ['scope' => '.openreviews'])
    </style>
@endpush
