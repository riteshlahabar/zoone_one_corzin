{{--
    The credit Google requires beside its place data: the unmodified official
    logo, 16-19px high with 10px of clear space (5px below), in the same box
    as the data, plus any data provider Google names.
    https://developers.google.com/maps/documentation/places/web-service/policies

    Expects: $credits (list of {name, url})
--}}
<div class="google-credit">
    <img src="{{ asset('assets/customer/google-maps-logo.svg') }}" alt="Google Maps" width="98" height="18">
    @foreach ($credits as $credit)
        @if ($credit['url'] !== null)
            <a href="{{ $credit['url'] }}" target="_blank" rel="nofollow noopener noreferrer">{{ $credit['name'] }}</a>
        @else
            <span>{{ $credit['name'] }}</span>
        @endif
    @endforeach
    <small>Subject to the
        <a href="https://maps.google.com/help/terms_maps/" target="_blank" rel="noopener noreferrer"><span translate="no">Google Maps</span> terms</a>
        and <a href="https://policies.google.com/privacy" target="_blank" rel="noopener noreferrer">Google Privacy Policy</a>.
        Details can be out of date; check before you travel.</small>
</div>
@once
    @push('styles')
        <style>
            .google-credit{display:flex;align-items:center;gap:6px 14px;flex-wrap:wrap;margin-top:6px;font-size:12px;color:#5e5e5e}
            .google-credit img{width:98px;height:18px;margin:10px 10px 5px}
            .google-credit small{font-size:11px;color:#5e5e5e}
            .google-credit a{color:var(--purple);font-weight:700}
        </style>
    @endpush
@endonce
