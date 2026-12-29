{{-- The "Email" side of the seller login (EmailCodeSignIn): the address, then
     the mailed code. --}}
<div>
    @if ($step === 'code')
        <form class="form active" wire:key="sign-in-email-code" wire:submit="verify" novalidate>
            <div class="notice show" role="status" style="overflow-wrap:anywhere">A six-digit sign-in code has been sent to <b>{{ $sentTo }}</b>.</div>

            <x-otp-boxes model="otp" id="otp" label="Six-digit code" autofocus>It expires {{ \App\Actions\Auth\RequestEmailOtpAction::VALID_MINUTES }} minutes after it was sent and works once. Check your spam folder if it has not arrived.</x-otp-boxes>

            <button class="primary" type="submit" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="verify">Verify and sign in</span>
                <span wire:loading wire:target="verify">Checking…</span>
            </button>

            <div style="display:flex;justify-content:space-between;gap:10px;margin-top:9px" wire:key="resend-{{ $sentAt }}-{{ $resendWait }}"
                x-data="{ left: {{ $resendWait }}, label() { return this.left < 60 ? this.left + 's' : Math.floor(this.left / 60) + ':' + String(this.left % 60).padStart(2, '0'); } }"
                x-init="const t = setInterval(() => { left > 0 ? left-- : clearInterval(t); }, 1000)">
                <button class="backlink" type="button" wire:click="resend" wire:loading.attr="disabled" wire:target="resend"
                    @if ($resendWait > 0) disabled @endif x-bind:disabled="left > 0" x-bind:style="left > 0 ? 'opacity:.6;cursor:default' : ''">
                    <span x-show="left > 0" @if ($resendWait === 0) style="display:none" @endif>Resend code in <span x-text="label()">{{ $resendWait }}s</span></span>
                    <span x-show="left === 0" @if ($resendWait > 0) style="display:none" @endif>Resend code</span>
                </button>
                <button class="backlink" type="button" wire:click="changeEmail">Change email</button>
            </div>
            @error('email')<div class="err" data-field="email">{{ $message }}</div>@enderror

            <div class="hint">Asking for a new code cancels the old one, so use the most recent one.</div>
        </form>
    @else
        <form class="form active" wire:key="sign-in-email" wire:submit="sendCode" novalidate>
            <div class="field">
                <label for="loginEmail">Email address <span class="req">*</span></label>
                <input id="loginEmail" data-field="email" type="email" maxlength="150" required
                    class="@error('email') is-invalid @enderror" autocomplete="email" wire:model="email"
                    placeholder="you@business.com">
                @error('email')<div class="err">{{ $message }}</div>@enderror
                <div class="hint">We send a six-digit sign-in code to this address.</div>
                @if ($notRegistered)
                    <button class="secondary" type="button" wire:click="createAccount">Create account</button>
                @endif
            </div>

            <button class="primary" type="submit" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="sendCode">Send code</span>
                <span wire:loading wire:target="sendCode">Sending…</span>
            </button>
        </form>
    @endif
</div>
