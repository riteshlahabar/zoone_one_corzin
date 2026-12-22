{{--
    Create account, step two (SendsRegisterCode): the code sent on WhatsApp to
    the mobile typed. Same look as the mobile sign-in code step; its styles are
    otp-styles and login-method-styles, both included by login.blade.php.
--}}
@php($wait = $this->registerResendIn())
<form wire:submit="register" novalidate class="otp-screen">
    <p class="sent-to" role="status">
        Code sent on WhatsApp to <b>+91 {{ $this->registerMaskedPhone() }}</b>
        {{-- Hidden on the owner's request 22/12/2026 (email fallback still works): ", or by email if WhatsApp was not working." --}}
    </p>

    <div class="field" data-field="code">
        <label for="reg-code">Six-digit code<span class="req">*</span></label>
        <input id="reg-code" class="otp-code" type="text" inputmode="numeric"
            autocomplete="one-time-code" maxlength="6" wire:model="code"
            placeholder="000000" autofocus>
        <span class="hint">It expires {{ \App\Actions\Auth\RequestPhoneOtpAction::VALID_MINUTES }} minutes after it was sent and works once.</span>
        @error('code')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </div>

    <button class="btn primary submit" type="submit" wire:loading.attr="disabled">
        <span wire:loading.remove wire:target="register">Verify and create account</span>
        <span wire:loading wire:target="register">Checking…</span>
    </button>

    <div class="otp-actions" data-field="phone" wire:key="reg-resend-{{ $codeSentAt }}-{{ $wait }}"
        x-data="{ left: {{ $wait }}, label() { return this.left < 60 ? this.left + 's' : Math.floor(this.left / 60) + ':' + String(this.left % 60).padStart(2, '0'); } }"
        x-init="const t = setInterval(() => { left > 0 ? left-- : clearInterval(t); }, 1000)">
        <button type="button" class="linkish" wire:click="resendRegisterCode" wire:loading.attr="disabled"
            wire:target="resendRegisterCode" @if ($wait > 0) disabled @endif x-bind:disabled="left > 0">
            <span x-show="left > 0" @if ($wait === 0) style="display: none" @endif>Resend code in
                <span class="countdown" x-text="label()">{{ $wait }}s</span></span>
            <span x-show="left === 0" @if ($wait > 0) style="display: none" @endif>Resend code</span>
        </button>
        <button type="button" class="linkish" wire:click="changeDetails">Change details</button>
    </div>

    @error('phone')
        <span class="field-error">{{ $message }}</span>
    @enderror
    @error('email')
        <span class="field-error">{{ $message }}</span>
    @enderror

    <p class="terms">Asking for a new code cancels the old one, so use the most recent one.</p>
</form>
