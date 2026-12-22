{{--
    Sign in / create account — content only, from the <main> of
    `zoone_one_customer_login_registration.html`. Header, footer and the demo
    navigator belong to the shell or to the design folder, never to this file.

    The design's *mobile* OTP box and Google button are still not reproduced:
    neither has a backend, and a fake one would be speculative code. The
    design's OTP idea does exist, on email rather than SMS — `/login/code`,
    linked from the sign-in tab. Codes sign an existing account in; creating
    one is still this screen's job.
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
                        $mode === 'register' => 'A few details and you are ready to shop.',
                        default => 'Sign in to continue exploring '.\App\Support\BusinessName::current().'.',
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
                <form wire:submit="register" novalidate>
                    <div class="field" data-field="name">
                        <label for="reg-name">Your name<span class="req">*</span></label>
                        <input id="reg-name" type="text" wire:model="name" autocomplete="name"
                            placeholder="Enter your full name">
                        @error('name')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="field" data-field="email">
                        <label for="reg-email">Email address<span class="req">*</span></label>
                        <input id="reg-email" type="email" wire:model="email" autocomplete="email"
                            placeholder="you@example.com">
                        @error('email')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="field" data-field="phone">
                        <label for="reg-phone">Mobile number</label>
                        <div class="phonerow">
                            <span class="prefix">+91</span>
                            <input id="reg-phone" type="tel" inputmode="numeric" maxlength="10"
                                wire:model="phone" autocomplete="tel-national"
                                placeholder="10-digit mobile number">
                        </div>
                        <span class="hint">Optional. Used for delivery updates.</span>
                        @error('phone')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="field" data-field="password">
                        <label for="reg-password">Create password<span class="req">*</span></label>
                        <input id="reg-password" type="password" wire:model="password"
                            autocomplete="new-password" placeholder="At least 8 characters">
                        @error('password')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="field" data-field="passwordConfirmation">
                        <label for="reg-password2">Repeat password<span class="req">*</span></label>
                        <input id="reg-password2" type="password" wire:model="passwordConfirmation"
                            autocomplete="new-password" placeholder="Repeat the password">
                        @error('passwordConfirmation')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <button class="btn primary submit" type="submit" wire:loading.attr="disabled">
                        Create my account
                    </button>

                    <p class="terms">
                        By continuing you agree to our Terms of Service and Privacy Policy. Your details
                        are used to manage your {{ \App\Support\BusinessName::current() }} account and orders.
                    </p>
                </form>
            @else
                <form wire:submit="signIn" novalidate>
                    <div class="field" data-field="email">
                        <label for="login-email">Email address<span class="req">*</span></label>
                        <input id="login-email" type="email" wire:model="email" autocomplete="email"
                            placeholder="you@example.com">
                        @error('email')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="field" data-field="password">
                        <label for="login-password">Password<span class="req">*</span></label>
                        <input id="login-password" type="password" wire:model="password"
                            autocomplete="current-password" placeholder="Enter your password">
                        @error('password')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <label class="checkline">
                        <input type="checkbox" wire:model="remember"> Keep me signed in
                    </label>

                    <button class="btn primary submit" type="submit" wire:loading.attr="disabled">
                        Sign in
                    </button>

                    <p class="terms">
                        Forgotten your password, or would rather not type one?
                        <a href="{{ route('customer.login.whatsapp') }}" wire:navigate>Get a sign-in code
                            on WhatsApp</a>, or <a href="{{ route('customer.login.code') }}" wire:navigate>email
                            me a code</a> instead.
                    </p>

                    <p class="terms">
                        New to {{ \App\Support\BusinessName::current() }}? Choose <b>Create account</b> above — it takes a minute.
                    </p>
                </form>
            @endif
        </div>
    </div>
</main>

@include('customer::account.login-styles')
