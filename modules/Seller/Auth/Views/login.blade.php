{{-- Vendor login, client design. Email or mobile number plus password. --}}
<section class="card">
    @include('seller-auth::partials.card-top', ['active' => 'login'])

    <div class="notice" id="forgot-notice">Password recovery is not available online yet. Contact ZOONE ONE support to reset your password.</div>

    <form class="form active" wire:submit="submit" novalidate>
        <div class="field">
            <label for="loginId">Email address or mobile number <span class="req">*</span></label>
            <input id="loginId" data-field="login" class="@error('login') is-invalid @enderror" required
                autocomplete="username" wire:model="login" placeholder="Enter your registered email or mobile">
            @error('login')<div class="err">{{ $message }}</div>@enderror
        </div>

        <div class="field">
            <label for="loginPassword">Password <span class="req">*</span></label>
            <div class="password">
                <input id="loginPassword" data-field="password" type="password" class="@error('password') is-invalid @enderror"
                    required autocomplete="current-password" wire:model="password" placeholder="Enter your password">
                <button type="button" class="show" data-show="loginPassword">SHOW</button>
            </div>
            @error('password')<div class="err">{{ $message }}</div>@enderror
        </div>

        <div class="forgot">
            <button type="button" onclick="document.getElementById('forgot-notice').classList.add('show')">Forgot password?</button>
        </div>

        <button class="primary" type="submit" wire:loading.attr="disabled">Sign in to Vendor Portal &nbsp; →</button>
        <div class="divider">BUSINESS PARTNER ACCESS</div>
        <div class="footnote">Use the email address or mobile number registered with your vendor account.</div>
    </form>
</section>
