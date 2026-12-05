<div class="container-fluid p-0">
    <div class="row m-0">
        <div class="col-12 p-0">
            <div class="login-card login-dark">
                <div>
                    <div>
                        <a class="logo" href="{{ url('/') }}">
                            <img class="img-fluid for-light" src="{{ asset('assets/images/logo/login.png') }}"
                                alt="{{ config('app.name') }}">
                            <img class="img-fluid for-dark" src="{{ asset('assets/images/logo/logo_dark.png') }}"
                                alt="{{ config('app.name') }}">
                        </a>
                    </div>

                    <div class="login-main">
                        <form class="theme-form" wire:submit="submit" novalidate>
                            <h4>Seller sign in</h4>
                            <p>Manage your store, orders and earnings.</p>

                            <div class="form-group">
                                <label class="col-form-label" for="seller-email">
                                    Email address <span class="text-danger">*</span>
                                </label>
                                <input class="form-control @error('email') is-invalid @enderror" id="seller-email"
                                    data-field="email" type="email" autocomplete="username" required
                                    wire:model.blur="email" placeholder="you@example.com">
                                @error('email')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label class="col-form-label" for="seller-password">
                                    Password <span class="text-danger">*</span>
                                </label>
                                <div class="form-input position-relative">
                                    <input class="form-control @error('password') is-invalid @enderror"
                                        id="seller-password" data-field="password" type="password"
                                        autocomplete="current-password" required wire:model="password"
                                        placeholder="••••••••">
                                    @error('password')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="form-group mb-0">
                                <div class="checkbox p-0">
                                    <input id="seller-remember" type="checkbox" wire:model="remember">
                                    <label class="text-muted" for="seller-remember">Keep me signed in</label>
                                </div>

                                <button class="btn btn-primary btn-block w-100 mt-3" type="submit"
                                    wire:loading.attr="disabled">
                                    <span wire:loading.remove wire:target="submit">Sign in</span>
                                    <span wire:loading wire:target="submit">Signing in…</span>
                                </button>
                            </div>

                            <p class="mt-4 mb-0 text-muted">
                                Not registered yet?
                                <a class="ms-1" href="{{ route('seller.register') }}">Open a store</a>
                            </p>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
