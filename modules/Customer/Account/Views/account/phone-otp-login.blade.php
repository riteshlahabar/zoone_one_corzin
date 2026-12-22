{{--
    Sign in with a code sent on WhatsApp to the mobile number. Content only —
    header and footer belong to the shell. Same markup and styles as the email
    code screen (the id is shared on purpose: login-styles is scoped to it).
--}}
<main id="account-otp-login" class="otp-screen">
    <div class="authshell">
        <div class="visual">
            <div class="visual-content">
                <div class="kicker">WELCOME TO {{ \App\Support\BusinessName::current() }}</div>
                <h1>Sign in with<br>WhatsApp.</h1>
                <p>We will send a six-digit code to your mobile number on WhatsApp. Enter it and you are in.</p>
                <div class="perks">
                    <div class="perk"><i aria-hidden="true">&#8982;</i> No password to remember</div>
                    <div class="perk"><i aria-hidden="true">&#10003;</i> WhatsApp down? The code comes by email</div>
                    <div class="perk"><i aria-hidden="true">&#65285;</i> The code expires in {{ $validMinutes }} minutes</div>
                </div>
            </div>
            <div class="visual-foot">
                One account for shopping and local discovery.<br>Discover Offers. Shop Smart.
            </div>
        </div>

        <div class="formside">
            <div class="formtop">
                <h2>{{ $step === 'code' ? 'Enter your code' : 'Sign in with WhatsApp' }}</h2>
                <p>
                    {{ $step === 'code'
                        ? 'We sent a six-digit code for ' . $this->maskedPhone() . ' on WhatsApp, or by email if WhatsApp was not working.'
                        : 'Enter the mobile number on your account and we will send you a sign-in code.' }}
                </p>
            </div>

            @if (session('success'))
                <div class="otp-flash" role="status">{{ session('success') }}</div>
            @endif

            @if ($step === 'code')
                <form wire:submit="verify" novalidate>
                    <div class="field" data-field="code">
                        <label for="otp-code">Six-digit code<span class="req">*</span></label>
                        <input id="otp-code" class="otp-code" type="text" inputmode="numeric"
                            autocomplete="one-time-code" maxlength="6" wire:model="code"
                            placeholder="000000" autofocus>
                        <span class="hint">
                            It expires {{ $validMinutes }} minutes after it was sent and works once.
                            Not on WhatsApp? Check your email, and its spam folder.
                        </span>
                        @error('code')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    @error('phone')
                        <span class="field-error">{{ $message }}</span>
                    @enderror

                    <button class="btn primary submit" type="submit" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="verify">Sign in</span>
                        <span wire:loading wire:target="verify">Checking…</span>
                    </button>

                    <div class="otp-actions">
                        <button type="button" class="linkish" wire:click="sendCode"
                            wire:loading.attr="disabled" wire:target="sendCode">
                            Send a new code
                        </button>
                        <button type="button" class="linkish" wire:click="changePhone">
                            Use a different number
                        </button>
                    </div>

                    <p class="terms">Asking for a new code cancels the old one, so use the most recent one.</p>
                </form>
            @else
                <form wire:submit="sendCode" novalidate>
                    <div class="field" data-field="phone">
                        <label for="otp-phone">Mobile number<span class="req">*</span></label>
                        <input id="otp-phone" type="tel" inputmode="numeric" maxlength="16" wire:model="phone"
                            autocomplete="tel-national" placeholder="10-digit mobile number">
                        @error('phone')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <button class="btn primary submit" type="submit" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="sendCode">Send me a code</span>
                        <span wire:loading wire:target="sendCode">Sending…</span>
                    </button>

                    <p class="terms">
                        Prefer email? <a href="{{ route('customer.login.code') }}" wire:navigate>Email me a code</a>,
                        or <a href="{{ route('customer.login') }}" wire:navigate>sign in with a password</a>.
                        Codes sign you in to an existing account —
                        <a href="{{ route('customer.login') }}" wire:navigate>create one first</a>.
                    </p>
                </form>
            @endif
        </div>
    </div>
</main>

@include('customer::account.login-styles')

@include('customer::account.otp-styles')
