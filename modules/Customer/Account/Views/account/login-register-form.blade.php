{{-- The Create account tab of login.blade.php. Mobile first: it is how the customer signs in.
     Step one checks every field and sends a code on WhatsApp; step two is register-code-step. --}}
@if ($registerStep === 'code')
    @include('customer::account.register-code-step')
@else
<form wire:submit="sendRegisterCode" novalidate>
    <div class="field" data-field="phone">
        <label for="reg-phone">Mobile number<span class="req">*</span></label>
        <div class="phonerow">
            <span class="prefix">+91</span>
            <input id="reg-phone" type="tel" inputmode="numeric" maxlength="10"
                wire:model="phone" autocomplete="tel-national"
                placeholder="10-digit mobile number">
        </div>
        <span class="hint">You sign in with a code sent to it on WhatsApp. Also used for delivery updates.</span>
        @error('phone')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </div>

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
        <span wire:loading.remove wire:target="sendRegisterCode">Send code on WhatsApp</span>
        <span wire:loading wire:target="sendRegisterCode">Sending…</span>
    </button>

    <p class="terms">
        By continuing you agree to our Terms of Service and Privacy Policy. Your details
        are used to manage your {{ \App\Support\BusinessName::current() }} account and orders.
    </p>
</form>
@endif
