{{--
    Sign in / create account — content only, from the <main> of
    `zoone_one_customer_login_registration.html`. Header, footer and the demo
    navigator belong to the shell or to the design folder, never to this file.

    Sign in has two ways, mobile first: a code on WhatsApp (the
    MobileCodeSignIn child) or a code by email (the OtpLogin child). The
    design's Google button is still not reproduced: it has no backend.
--}}
<main id="account-login">
    <div class="authshell">
        <div class="visual">
            <div class="visual-content">
                <div class="kicker">WELCOME TO {{ \App\Support\BusinessName::current() }}</div>
                <h1>Everything nearby.<br>One simple account.</h1>
                <p>Discover local stores, shop great offers and keep every order organised in one place.</p>
                <div class="perks">
                    <div class="perk"><i aria-hidden="true">&#8982;</i> Discover nearby businesses</div>
                    <div class="perk"><i aria-hidden="true">&#65285;</i> Access exclusive offers</div>
                    <div class="perk"><i aria-hidden="true">&#10003;</i> Track every order</div>
                    <div class="perk"><i aria-hidden="true">&#8982;</i> Save your delivery addresses</div>
                </div>
            </div>
            <div class="visual-foot">
                One account for shopping and local discovery.<br>Discover Offers. Shop Smart.
            </div>
        </div>

        <div class="formside">
            <div class="formtop">
                <h2>{{ $mode === 'register' ? 'Create your account' : 'Welcome back' }}</h2>
                <p>
                    {{ match (true) {
                        $buying => 'Sign in or register to continue with your purchase.',
                        $booking => 'Sign in or register to continue with your booking. Your choices are kept.',
                        $mode === 'register' => 'A few details and you are ready to shop.',
                        $via === 'email' => 'Sign in with your email address. We send you a code by email.',
                        default => 'Sign in with your mobile number. We send you a code on WhatsApp.',
                    } }}
                </p>
            </div>

            <div class="tabs" role="tablist">
                <button type="button" class="tab @if ($mode === 'login') active @endif" role="tab"
                    aria-selected="{{ $mode === 'login' ? 'true' : 'false' }}"
                    wire:click="setMode('login')">Sign in</button>
                <button type="button" class="tab @if ($mode === 'register') active @endif" role="tab"
                    aria-selected="{{ $mode === 'register' ? 'true' : 'false' }}"
                    wire:click="setMode('register')">Create account</button>
            </div>

            @if ($mode === 'register')
                @include('customer::account.login-register-form')
            @else
                <fieldset class="method-switch">
                    <legend class="sr-only">Sign in with</legend>
                    <label class="method @if ($via !== 'email') active @endif">
                        <input type="radio" name="sign-in-via" value="mobile" wire:model.live="via">
                        <span>Mobile number</span>
                    </label>
                    <label class="method @if ($via === 'email') active @endif">
                        <input type="radio" name="sign-in-via" value="email" wire:model.live="via">
                        <span>Email</span>
                    </label>
                </fieldset>

                @if ($via === 'email')
                    <livewire:customer.account.otp-login wire:key="email-code-sign-in" />
                @else
                    <livewire:customer.account.mobile-code-sign-in wire:key="mobile-code-sign-in" />
                @endif

                <p class="terms">
                    New to {{ \App\Support\BusinessName::current() }}? Choose <b>Create account</b> above — it takes a minute.
                </p>
            @endif
        </div>
    </div>
</main>

@include('customer::account.login-styles')

@include('customer::account.otp-styles')

@include('customer::account.login-method-styles')
