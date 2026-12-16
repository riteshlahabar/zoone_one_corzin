{{-- Shown at /seller/register while Admin → Business settings has seller
     self-signup switched off. Existing vendors can still sign in. --}}
<section class="card">
    @include('seller-auth::partials.card-top', ['active' => 'register'])

    <div class="notice show" role="status">
        New seller registrations are closed at the moment. Please check back later.
    </div>
    <div class="footnote">Already a {{ \App\Support\BusinessName::current() }} partner? <a href="{{ route('seller.login') }}">Sign in to your vendor account</a>.</div>
</section>
