{{-- The "Email" side of the vendor login: email and password. --}}
<form class="form active" wire:submit="submit" novalidate>
    @include('seller-auth::partials.input', ['name' => 'login', 'id' => 'loginId', 'label' => 'Email address', 'type' => 'email', 'placeholder' => 'you@business.com', 'autocomplete' => 'username'])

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
        <a class="backlink" href="{{ route('seller.password.forgot') }}">Forgot password?</a>
    </div>

    <button class="primary" type="submit" wire:loading.attr="disabled">Sign in to Vendor Portal &nbsp; →</button>
</form>
