{{-- Vendor password reset, in the login card's design. Step one asks for the
     email; step two takes the mailed code and the new password together. The
     notice reads the same whether or not the address has an account. --}}
<section class="card">
    @include('seller-auth::partials.card-top', [
        'active' => 'forgot',
        'heading' => 'Reset your password',
        'intro' => 'We will email a code to your registered address.',
    ])

    @if ($requestedEmail === '')
        <form class="form active" wire:key="reset-email" wire:submit="sendCode" novalidate>
            @include('seller-auth::partials.input', ['name' => 'email', 'id' => 'resetEmail', 'label' => 'Registered email address', 'type' => 'email', 'placeholder' => 'you@business.com', 'autocomplete' => 'email'])

            <button class="primary" type="submit" wire:loading.attr="disabled">Send reset code &nbsp; →</button>
        </form>
    @else
        <div class="notice show" role="status">
            If {{ $requestedEmail }} belongs to an active vendor account, a six-digit code is on its way. It is valid for {{ $validMinutes }} minutes.
            If nothing arrives, check your spam folder, ask for a new code, or contact {{ \App\Support\BusinessName::current() }} support.
        </div>

        <form class="form active" wire:key="reset-password" wire:submit="resetPassword" novalidate>
            <div class="field">
                <label for="resetCode">Six-digit code <span class="req">*</span></label>
                <input id="resetCode" data-field="code" class="@error('code') is-invalid @enderror" required inputmode="numeric"
                    maxlength="6" autocomplete="one-time-code" wire:model="code" placeholder="••••••">
                @error('code')<div class="err">{{ $message }}</div>@enderror
            </div>

            <div class="field">
                <label for="resetPassword">New password <span class="req">*</span></label>
                <div class="password">
                    <input id="resetPassword" data-field="password" type="password" class="@error('password') is-invalid @enderror"
                        minlength="8" required autocomplete="new-password" wire:model="password" placeholder="At least 8 characters">
                    <button type="button" class="show" data-show="resetPassword">SHOW</button>
                </div>
                @error('password')<div class="err">{{ $message }}</div>@enderror
            </div>

            <div class="field">
                <label for="resetPasswordConfirmation">Confirm new password <span class="req">*</span></label>
                <div class="password">
                    <input id="resetPasswordConfirmation" data-field="passwordConfirmation" type="password" class="@error('passwordConfirmation') is-invalid @enderror"
                        required autocomplete="new-password" wire:model="passwordConfirmation" placeholder="Repeat the new password">
                    <button type="button" class="show" data-show="resetPasswordConfirmation">SHOW</button>
                </div>
                @error('passwordConfirmation')<div class="err">{{ $message }}</div>@enderror
            </div>

            <button class="primary" type="submit" wire:loading.attr="disabled">Change password &nbsp; →</button>
            <button class="backlink" style="margin-top:12px" type="button" wire:click="changeEmail">← Change email or ask for a new code</button>
        </form>
    @endif

    <div class="footnote">Remembered it? <a class="backlink" href="{{ route('seller.login', ['via' => 'email']) }}">Back to Vendor Login</a></div>
</section>
