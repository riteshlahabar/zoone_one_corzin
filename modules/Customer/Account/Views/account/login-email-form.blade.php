{{-- The "Email" side of the Sign in tab: email and password, as before. --}}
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
        <a href="{{ route('customer.login.code') }}" wire:navigate>Email me a code</a> instead.
    </p>
</form>
