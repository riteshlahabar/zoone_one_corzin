{{-- Opening a store. Same Cuba login-card shell as login.blade.php beside it,
     widened to two columns because this form has nine fields rather than two.
     Required fields carry the red asterisk and every field reports its own
     message inline, per docs/rules/validation.md. --}}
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

                    <div class="login-main" style="max-width: 640px;">
                        <form class="theme-form" wire:submit="submit" novalidate>
                            <h4>Open a store on {{ config('app.name') }}</h4>
                            <p>
                                Tell us about the store and create your sign-in. Our team reviews
                                every store before it can take orders — you will be able to upload
                                your KYC documents as soon as you are signed in.
                            </p>

                            <h6 class="mt-4 mb-3 text-muted">The store</h6>

                            <div class="form-group">
                                <label class="col-form-label" for="store-name">
                                    Store name <span class="text-danger">*</span>
                                </label>
                                <input class="form-control @error('storeName') is-invalid @enderror" id="store-name"
                                    data-field="storeName" type="text" required wire:model.blur="storeName"
                                    placeholder="The name customers will see">
                                @error('storeName')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label class="col-form-label" for="store-vertical">
                                    What does it sell? <span class="text-danger">*</span>
                                </label>
                                <select class="form-control @error('superCategoryId') is-invalid @enderror"
                                    id="store-vertical" data-field="superCategoryId" required
                                    wire:model.blur="superCategoryId">
                                    <option value="">Choose one…</option>
                                    @foreach ($verticals as $vertical)
                                        <option value="{{ $vertical->id }}">{{ $vertical->name }}</option>
                                    @endforeach
                                </select>
                                @error('superCategoryId')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label class="col-form-label" for="store-address">
                                    Street address <span class="text-danger">*</span>
                                </label>
                                <input class="form-control @error('addressLine') is-invalid @enderror"
                                    id="store-address" data-field="addressLine" type="text" required
                                    wire:model.blur="addressLine" placeholder="Shop number, building, street, area">
                                @error('addressLine')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label class="col-form-label" for="store-pincode">
                                    Pincode <span class="text-danger">*</span>
                                </label>
                                <input class="form-control @error('pincode') is-invalid @enderror" id="store-pincode"
                                    data-field="pincode" type="text" inputmode="numeric" maxlength="6" required
                                    wire:model.blur="pincode" placeholder="411001">
                                @error('pincode')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                {{-- The city and state are the pincode's, not typed, so the owner
                                     sees where the store is being placed before submitting. --}}
                                @if ($resolvedPlace !== '')
                                    <small class="form-text text-success">{{ $resolvedPlace }}</small>
                                @else
                                    <small class="form-text text-muted">
                                        We fill in the city and state from your pincode.
                                    </small>
                                @endif
                            </div>

                            <h6 class="mt-4 mb-3 text-muted">Your sign-in</h6>

                            <div class="form-group">
                                <label class="col-form-label" for="owner-name">
                                    Your full name <span class="text-danger">*</span>
                                </label>
                                <input class="form-control @error('ownerName') is-invalid @enderror" id="owner-name"
                                    data-field="ownerName" type="text" autocomplete="name" required
                                    wire:model.blur="ownerName" placeholder="As it appears on your KYC documents">
                                @error('ownerName')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label class="col-form-label" for="owner-email">
                                    Email address <span class="text-danger">*</span>
                                </label>
                                <input class="form-control @error('email') is-invalid @enderror" id="owner-email"
                                    data-field="email" type="email" autocomplete="username" required
                                    wire:model.blur="email" placeholder="you@example.com">
                                @error('email')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                <small class="form-text text-muted">
                                    This is what you sign in with, and where the approval decision goes.
                                </small>
                            </div>

                            <div class="form-group">
                                <label class="col-form-label" for="owner-phone">
                                    Mobile number <span class="text-danger">*</span>
                                </label>
                                <input class="form-control @error('phone') is-invalid @enderror" id="owner-phone"
                                    data-field="phone" type="tel" inputmode="numeric" maxlength="10" required
                                    wire:model.blur="phone" placeholder="9876543210">
                                @error('phone')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                <small class="form-text text-muted">
                                    Shown to customers as the store's contact number.
                                </small>
                            </div>

                            <div class="form-group">
                                <label class="col-form-label" for="owner-password">
                                    Password <span class="text-danger">*</span>
                                </label>
                                <input class="form-control @error('password') is-invalid @enderror" id="owner-password"
                                    data-field="password" type="password" autocomplete="new-password" required
                                    wire:model="password" placeholder="At least 8 characters">
                                @error('password')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label class="col-form-label" for="owner-password-confirm">
                                    Repeat password <span class="text-danger">*</span>
                                </label>
                                <input class="form-control @error('passwordConfirmation') is-invalid @enderror"
                                    id="owner-password-confirm" data-field="passwordConfirmation" type="password"
                                    autocomplete="new-password" required wire:model="passwordConfirmation"
                                    placeholder="••••••••">
                                @error('passwordConfirmation')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group mb-0">
                                <button class="btn btn-primary btn-block w-100 mt-3" type="submit"
                                    wire:loading.attr="disabled">
                                    <span wire:loading.remove wire:target="submit">Open my store</span>
                                    <span wire:loading wire:target="submit">Creating your store…</span>
                                </button>
                            </div>

                            <p class="mt-4 mb-0 text-muted">
                                Already have a store?
                                <a class="ms-1" href="{{ route('seller.login') }}">Sign in</a>
                            </p>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
