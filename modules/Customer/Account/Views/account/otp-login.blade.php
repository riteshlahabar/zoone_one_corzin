{{--
    The "Email" side of the Sign in tab (OtpLogin): the address, then the
    mailed code. Its styles come with the page: login-styles, otp-styles and
    login-method-styles, all included by login.blade.php.
--}}
<div class="otp-screen">
    @if (session('success'))
        <div class="otp-flash" role="status">{{ session('success') }}</div>
    @endif

    @if ($step === 'code')
        <form wire:submit="verify" novalidate>
            <p class="sent-to" style="overflow-wrap: anywhere">We emailed a six-digit code to <b>{{ $email }}</b></p>

            <x-otp-boxes model="code" id="otp-code" label="Six-digit code" autofocus>
                It expires {{ $validMinutes }} minutes after it was sent and works once.
                Check your spam folder if it has not arrived.
            </x-otp-boxes>

            <button class="btn primary submit" type="submit" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="verify">Verify and sign in</span>
                <span wire:loading wire:target="verify">Checking…</span>
            </button>

            <div class="otp-actions" data-field="email">
                <button type="button" class="linkish" wire:click="sendCode"
                    wire:loading.attr="disabled" wire:target="sendCode">
                    Send a new code
                </button>
                <button type="button" class="linkish" wire:click="changeEmail">
                    Use a different address
                </button>
            </div>

            @error('email')
                <span class="field-error">{{ $message }}</span>
            @enderror

            <p class="terms">Asking for a new code cancels the old one, so use the most recent email.</p>
        </form>
    @else
        <form wire:submit="sendCode" novalidate>
            <div class="field" data-field="email">
                <label for="login-email">Email address<span class="req">*</span></label>
                <input id="login-email" type="email" wire:model="email" autocomplete="email"
                    placeholder="you@example.com">
                @error('email')
                    <span class="field-error">{{ $message }}</span>
                @enderror
                @if ($notRegistered)
                    <button type="button" class="btn light create-account" wire:click="createAccount">
                        Create account
                    </button>
                @endif
            </div>

            <button class="btn primary submit" type="submit" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="sendCode">Email me a code</span>
                <span wire:loading wire:target="sendCode">Sending…</span>
            </button>
        </form>
    @endif
</div>
