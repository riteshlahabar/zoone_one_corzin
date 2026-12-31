{{-- `/stores/{id}/rooms`. Expects: $store, $settings, $free (null while something typed has to be corrected), $shown (the ones the filter lets through), $picks (ids of the rooms picked), $chosen (null while choosing), $coupon and $offers (null while choosing), $signedIn --}}
<main id="lodge" class="wrap">
    <div class="breadcrumb">
        <a href="{{ route('customer.home') }}" wire:navigate>Home</a> &nbsp;&rsaquo;&nbsp;
        <a href="{{ route('customer.store', ['id' => $store->id]) }}" wire:navigate>{{ $store->store_name }}</a> &nbsp;&rsaquo;&nbsp;
        <b>{{ $chosen === null ? 'Book a room' : 'Review and pay' }}</b>
    </div>

    @if ($chosen === null)
        @include('customer::lodging.choose')
    @else
        @include('customer::lodging.review')
    @endif

    @include('customer::payment.script')
</main>

@push('styles')
    <style>@include('customer::lodging.css')@include('customer::lodging.book-css')@include('customer::lodging.facilities-css')@include('customer::lodging.photos-css')@include('customer::lodging.picks-css')@include('customer::service.css.booking-coupon')</style>
@endpush
