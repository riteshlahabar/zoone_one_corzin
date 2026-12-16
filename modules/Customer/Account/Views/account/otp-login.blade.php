{{--
    Sign in with an emailed code. Content only — header and footer belong to
    the shell.

    It reuses the authshell markup and `login-styles` from the sign-in page
    rather than restyling: this is the same front door with a different key,
    and the design has one login visual. The two extra rules at the bottom are
    the flash banner and the code box, neither of which the password form needs.
--}}
<main id="account-otp-login">
    <div class="authshell">
        <div class="visual">
            <div class="visual-content">
                <div class="kicker">WELCOME TO {{ \App\Support\BusinessName::current() }}</div>
                <h1>No password?<br>No problem.</h1>
                <p>We will email you a six-digit code. Enter it and you are in.</p>
                <div class="perks">
                    <div class="perk"><i aria-hidden="true">&#8982;</i> Nothing to remember</div>
                    <div class="perk"><i aria-hidden="true">&#10003;</i> Works on any device</div>
                    <div class="perk"><i aria-hidden="true">&#65285;</i> The code expires in {{ $validMinutes }} minutes</div>
                </div>
            </div>
            <div class="visual-foot">
                One account for shopping and local discovery.<br>Discover Offers. Shop Smart.
            </div>
        </div>

        <div class="formside">
            <div class="formtop">
                <h2>{{ $step === 'code' ? 'Enter your code' : 'Sign in with a code' }}</h2>
                <p>
                    {{ $step === 'code'
                        ? 'We emailed a six-digit code to ' . $email . '.'
                        : 'Tell us your email address and we will send you a sign-in code.' }}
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
                            Check your spam folder if it has not arrived.
                        </span>
                        @error('code')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    @error('email')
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
                        <button type="button" class="linkish" wire:click="changeEmail">
                            Use a different address
                        </button>
                    </div>

                    <p class="terms">
                        Asking for a new code cancels the old one, so use the most recent email.
                    </p>
                </form>
            @else
                <form wire:submit="sendCode" novalidate>
                    <div class="field" data-field="email">
                        <label for="otp-email">Email address<span class="req">*</span></label>
                        <input id="otp-email" type="email" wire:model="email" autocomplete="email"
                            placeholder="you@example.com">
                        @error('email')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <button class="btn primary submit" type="submit" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="sendCode">Email me a code</span>
                        <span wire:loading wire:target="sendCode">Sending…</span>
                    </button>

                    <p class="terms">
                        Prefer a password? <a href="{{ route('customer.login') }}" wire:navigate>Sign in
                            the usual way</a>. New to {{ \App\Support\BusinessName::current() }}? Codes sign you in to an existing
                        account — <a href="{{ route('customer.login') }}" wire:navigate>create one
                            first</a>.
                    </p>
                </form>
            @endif
        </div>
    </div>
</main>

@include('customer::account.login-styles')

<style>
    /* The two things the password form has no use for. */
    #account-otp-login .otp-flash {
        border-radius: 12px;
        padding: 13px 15px;
        font-size: 11px;
        font-weight: 700;
        margin-bottom: 16px;
        background: rgba(22, 134, 91, .10);
        color: #16865b;
    }

    #account-otp-login .otp-code {
        letter-spacing: .55em;
        font-size: 22px;
        font-weight: 700;
        text-align: center;
    }

    #account-otp-login .otp-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 18px;
        margin-top: 14px;
    }

    #account-otp-login .linkish {
        background: none;
        border: 0;
        padding: 0;
        font: inherit;
        font-size: 12px;
        font-weight: 700;
        color: var(--brand, #e8552a);
        cursor: pointer;
        text-decoration: underline;
    }

    #account-otp-login .linkish:disabled {
        opacity: .55;
        cursor: default;
    }
</style>
