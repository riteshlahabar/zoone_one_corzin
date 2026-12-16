{{--
    The closing "become a seller" banner.

    The call to action goes to the seller panel's sign-in when that route is
    registered and falls back to the shell's notify() when it is not —
    the same Route::has() rule the shell's header and footer follow. No public
    vendor-signup screen exists in this phase, so none is linked to.
--}}
@push('styles')
    <style>
        .sellerbanner{border-radius:23px;padding:32px 38px;background:radial-gradient(circle at 90% 0%,rgba(245,130,0,.30),transparent 28%),linear-gradient(110deg,var(--navy-bar),#29206F 68%,var(--purple));color:var(--white);display:flex;align-items:center;justify-content:space-between;gap:25px;position:relative;overflow:hidden}
        .sellerbanner:after{content:'Z';position:absolute;right:24%;top:-75px;font-family:var(--font-display);font-weight:800;font-size:240px;color:rgba(255,255,255,.035)}
        .sellerbanner .kicker{color:var(--orange)}
        .sellerbanner h2{font-family:var(--font-display);font-size:25px;letter-spacing:-.8px;margin:0 0 8px}
        .sellerbanner p{font-size:13px;color:rgba(255,255,255,.78);margin:0}
        .sellerbanner .btn{background:var(--orange);color:var(--white);box-shadow:0 9px 20px rgba(245,130,0,.25);position:relative;z-index:1;white-space:nowrap}
        .sellerbanner .btn:hover{background:var(--white);color:var(--purple)}
        @media(max-width:760px){
            .sellerbanner{padding:25px 22px;display:block}
            .sellerbanner h2{font-size:21px}
            .sellerbanner .btn{margin-top:18px}
        }
    </style>
@endpush

<section style="padding-top:0">
    <div class="wrap">
        <div class="sellerbanner" id="seller">
            <div>
                <div class="kicker">FOR BUSINESS OWNERS</div>
                <h2>Bring your business closer to everyone.</h2>
                <p>Sell products, offer services and reach more customers with {{ \App\Support\BusinessName::current() }}.</p>
            </div>
            {{-- The design's own button fired
                 notify('Vendor registration will be available soon.'). It is
                 available now, so the banner links to it; the fallback stays
                 for the case where the Seller module is not loaded at all. --}}
            @if (Route::has('seller.register') && $business->seller_signup_enabled)
                <a class="btn" href="{{ route('seller.register') }}">Become a Seller <span>&rarr;</span></a>
            @else
                <button type="button" class="btn"
                    onclick="notify('Vendor registration is not connected yet.')">Become a Seller
                    <span>&rarr;</span></button>
            @endif
        </div>
    </div>
</section>
