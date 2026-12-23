{{-- Vendor login, client design. Two ways to sign in, as on the customer
     sign-in, mobile first: a code on WhatsApp (the MobileCodeSignIn child) or
     email and password (login-email-form). --}}
<section class="card">
    @include('seller-auth::partials.card-top', ['active' => 'login'])

    @if (session('success'))
        <div class="notice show" role="status">{{ session('success') }}</div>
    @endif

    <div class="choices method-switch" role="radiogroup" aria-label="Sign in with">
        <label class="choice">
            <input type="radio" name="sign-in-via" value="mobile" wire:model.live="via">
            <span>Mobile number</span>
        </label>
        <label class="choice">
            <input type="radio" name="sign-in-via" value="email" wire:model.live="via">
            <span>Email</span>
        </label>
    </div>

    @if ($via === 'email')
        @include('seller-auth::partials.login-email-form')
    @else
        {{-- EnsureSellerRole's refusal; the email form shows it under its own field. --}}
        @error('login')<div class="notice error show" role="alert">{{ $message }}</div>@enderror

        <livewire:seller.auth.mobile-code-sign-in wire:key="mobile-code-sign-in" />
    @endif

    <div class="divider">BUSINESS PARTNER ACCESS</div>
    <div class="footnote">Use the {{ $via === 'email' ? 'email address' : 'mobile number' }} registered with your vendor account.</div>
</section>
