{{--
    The "Mobile number" side of the Sign in tab (MobileCodeSignIn): the number,
    then the code from WhatsApp. Its styles come with the page: login-styles,
    otp-styles and login-method-styles, all included by login.blade.php.
--}}
<div class="otp-screen mobile-signin">
    @if (session('success'))
        <div class="otp-flash" role="status">{{ session('success') }}</div>
    @endif

    @if ($step === 'code')
        @php($wait = $this->resendIn())
        <form wire:submit="verify" novalidate>
            <p class="sent-to" role="status">
                Sign-in code sent on WhatsApp to <b>+91 {{ $this->maskedPhone() }}</b>
                {{-- Hidden on the owner's request 22/12/2026 (email fallback still works): ", or by email if WhatsApp was not working." --}}
            </p>

            <div class="field" data-field="code">
                <label for="otp-code">Six-digit code<span class="req">*</span></label>
                <input id="otp-code" class="otp-code" type="text" inputmode="numeric"
                    autocomplete="one-time-code" maxlength="6" wire:model="code"
                    placeholder="000000" autofocus>
                <span class="hint">
                    It expires {{ $validMinutes }} minutes after it was sent and works once.
                    {{-- Hidden on the owner's request 22/12/2026: "Not on WhatsApp? Check your email, and its spam folder." --}}
                </span>
                @error('code')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <button class="btn primary submit" type="submit" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="verify">Verify and sign in</span>
                <span wire:loading wire:target="verify">Checking…</span>
            </button>

            <div class="otp-actions" data-field="phone" wire:key="resend-{{ $sentAt }}-{{ $wait }}"
                x-data="{ left: {{ $wait }}, label() { return this.left < 60 ? this.left + 's' : Math.floor(this.left / 60) + ':' + String(this.left % 60).padStart(2, '0'); } }"
                x-init="const t = setInterval(() => { left > 0 ? left-- : clearInterval(t); }, 1000)">
                <button type="button" class="linkish" wire:click="resend" wire:loading.attr="disabled"
                    wire:target="resend" @if ($wait > 0) disabled @endif x-bind:disabled="left > 0">
                    <span x-show="left > 0" @if ($wait === 0) style="display: none" @endif>Resend code in
                        <span class="countdown" x-text="label()">{{ $wait }}s</span></span>
                    <span x-show="left === 0" @if ($wait > 0) style="display: none" @endif>Resend code</span>
                </button>
                <button type="button" class="linkish" wire:click="changePhone">Change number</button>
            </div>

            @error('phone')
                <span class="field-error">{{ $message }}</span>
            @enderror

            <p class="terms">Asking for a new code cancels the old one, so use the most recent one.</p>
        </form>
    @else
        <form wire:submit="sendCode" novalidate>
            <div class="field" data-field="phone">
                <label for="login-phone">Mobile number<span class="req">*</span></label>
                <div class="phonerow">
                    <span class="prefix">+91</span>
                    <input id="login-phone" type="tel" inputmode="numeric" maxlength="10" wire:model="phone"
                        autocomplete="tel-national" placeholder="10-digit mobile number">
                </div>
                <span class="hint">We send a six-digit sign-in code to this number on WhatsApp.</span>
                @error('phone')
                    <span class="field-error">{{ $message }}</span>
                @enderror
                @if ($notRegistered)
                    <button type="button" class="btn light create-account" wire:click="createAccount">
                        Create account
                    </button>
                @endif
            </div>

            <button class="btn primary submit" type="submit" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="sendCode">Send code on WhatsApp</span>
                <span wire:loading wire:target="sendCode">Sending…</span>
            </button>
        </form>
    @endif
</div>
