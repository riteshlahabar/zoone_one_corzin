<div>
    <form class="theme-form" wire:submit="login" novalidate>
        <h4>Admin sign in</h4>
        <p>Enter your admin email and password</p>

        <div class="form-group" data-crud-field="email">
            <label class="col-form-label" for="login-email">
                Email <span class="text-danger" aria-hidden="true">*</span>
            </label>
            <input id="login-email" class="form-control @error('email') is-invalid @enderror" type="email"
                autocomplete="username" wire:model="email" placeholder="you@example.com">
            @error('email')
                <div class="d-block invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group" data-crud-field="password">
            <label class="col-form-label" for="login-password">
                Password <span class="text-danger" aria-hidden="true">*</span>
            </label>
            <div class="form-input position-relative">
                <input id="login-password" class="form-control @error('password') is-invalid @enderror"
                    type="password" autocomplete="current-password" wire:model="password" placeholder="••••••••">
            </div>
            @error('password')
                <div class="d-block invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group mb-0">
            <div class="form-check checkbox-solid-info">
                <input id="login-remember" class="form-check-input" type="checkbox" wire:model="remember">
                <label class="form-check-label" for="login-remember">Keep me signed in</label>
            </div>

            <button class="btn btn-primary btn-block w-100 mt-3" type="submit" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="login">Sign in</span>
                <span wire:loading wire:target="login">Signing in…</span>
            </button>
        </div>
    </form>
</div>
