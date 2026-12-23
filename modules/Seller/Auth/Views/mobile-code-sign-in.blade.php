{{-- The "Mobile number" side of the vendor login (MobileCodeSignIn): the
     number, then the code from WhatsApp. The email fallback is not mentioned
     on screen (owner, 22/12/2026). --}}
<div>
    @if ($step === 'code')
        <form class="form active" wire:key="sign-in-code" wire:submit="verify" novalidate>
            <div class="notice show" role="status">Sign-in code sent on WhatsApp to <b>+91 {{ $maskedPhone }}</b></div>

            <div class="field">
                <label for="otp">Six-digit code <span class="req">*</span></label>
                <input id="otp" data-field="otp" class="@error('otp') is-invalid @enderror" required inputmode="numeric"
                    maxlength="6" autocomplete="one-time-code" wire:model="otp" placeholder="••••••" autofocus>
                @error('otp')<div class="err">{{ $message }}</div>@enderror
                <div class="hint">It expires {{ \App\Actions\Auth\RequestPhoneOtpAction::VALID_MINUTES }} minutes after it was sent and works once.</div>
            </div>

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
                <button class="backlink" type="button" wire:click="changePhone">Change number</button>
            </div>
            @error('phone')<div class="err" data-field="phone">{{ $message }}</div>@enderror

            <div class="hint">Asking for a new code cancels the old one, so use the most recent one.</div>
        </form>
    @else
        <form class="form active" wire:key="sign-in-phone" wire:submit="sendCode" novalidate>
            <div class="field">
                <label for="loginMobile">Mobile number <span class="req">*</span></label>
                <div class="phonerow">
                    <span class="prefix">+91</span>
                    <input id="loginMobile" data-field="phone" type="tel" inputmode="numeric" maxlength="10" required
                        class="@error('phone') is-invalid @enderror" autocomplete="tel-national" wire:model="phone"
                        placeholder="10-digit mobile number">
                </div>
                @error('phone')<div class="err">{{ $message }}</div>@enderror
                <div class="hint">We send a six-digit sign-in code to this number on WhatsApp.</div>
                @if ($notRegistered)
                    <button class="secondary" type="button" wire:click="createAccount">Create account</button>
                @endif
            </div>

            <button class="primary" type="submit" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="sendCode">Send code on WhatsApp</span>
                <span wire:loading wire:target="sendCode">Sending…</span>
            </button>
        </form>
    @endif
</div>
