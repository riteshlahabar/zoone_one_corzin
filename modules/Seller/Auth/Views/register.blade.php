{{-- Vendor registration, client design. Required fields carry the red
     asterisk; every field reports its own message inline. After the details
     pass, the verification box opens and the same form submits the code. --}}
<section class="card">
    @include('seller-auth::partials.card-top', ['active' => 'register'])

    @if ($otpSent)
        <div class="notice show">We sent a verification code to {{ $email }} and {{ $phone }}. Enter it below to create your account.</div>
    @endif

    <form class="form active" wire:submit="submit" novalidate>
        <div class="two">
            @include('seller-auth::partials.input', ['name' => 'ownerName', 'id' => 'owner', 'label' => 'Owner / Contact person', 'placeholder' => 'Full name', 'autocomplete' => 'name'])
            @include('seller-auth::partials.input', ['name' => 'phone', 'id' => 'mobile', 'label' => 'Mobile number', 'type' => 'tel', 'placeholder' => '98765 43210', 'autocomplete' => 'tel-national'])
        </div>

        @include('seller-auth::partials.input', ['name' => 'email', 'id' => 'email', 'label' => 'Business email address', 'type' => 'email', 'placeholder' => 'you@business.com', 'autocomplete' => 'email'])

        <div class="field">
            <label>What do you want to list? <span class="req">*</span></label>
            <div class="choices @error('superCategoryId') is-invalid @enderror" data-field="superCategoryId" tabindex="-1">
                @foreach ($verticals as $vertical)
                    <label class="choice">
                        <input type="radio" name="superCategoryId" value="{{ $vertical->id }}" wire:model.live="superCategoryId">
                        {{ $vertical->name }}
                    </label>
                @endforeach
            </div>
            @error('superCategoryId')<div class="err">{{ $message }}</div>@enderror
        </div>

        @include('seller-auth::partials.input', ['name' => 'storeName', 'id' => 'business', 'label' => 'Business name', 'placeholder' => 'Enter your business / brand name', 'autocomplete' => 'organization'])
        @include('seller-auth::partials.input', ['name' => 'addressLine', 'id' => 'address', 'label' => 'Address line 1', 'placeholder' => 'Shop number, building, street', 'autocomplete' => 'address-line1'])

        <div class="two">
            <div class="field">
                <label for="address2">Address line 2</label>
                <input id="address2" data-field="addressLine2" class="@error('addressLine2') is-invalid @enderror"
                    wire:model="addressLine2" placeholder="Area, locality (optional)" autocomplete="address-line2">
                @error('addressLine2')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="landmark">Landmark</label>
                <input id="landmark" data-field="landmark" class="@error('landmark') is-invalid @enderror"
                    wire:model="landmark" placeholder="Near … (optional)">
                @error('landmark')<div class="err">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="two">
            <div class="field">
                <label for="pincode">Pincode <span class="req">*</span></label>
                <input id="pincode" data-field="pincode" class="@error('pincode') is-invalid @enderror" inputmode="numeric"
                    maxlength="6" required wire:model.live.debounce.400ms="pincode" placeholder="e.g. 411001" autocomplete="postal-code">
                @error('pincode')<div class="err">{{ $message }}</div>@enderror
                @if ($resolvedPlace !== '')<div class="hint">{{ $resolvedPlace }}</div>@endif
            </div>
            @include('seller-auth::partials.input', ['name' => 'city', 'id' => 'city', 'label' => 'City', 'placeholder' => 'City or district', 'autocomplete' => 'address-level2'])
        </div>

        <div class="field">
            <label for="state">State <span class="req">*</span></label>
            <select id="state" data-field="state" class="@error('state') is-invalid @enderror" wire:model="state" autocomplete="address-level1">
                <option value="">Select state / union territory</option>
                @foreach ($states as $stateName)
                    <option value="{{ $stateName }}">{{ $stateName }}</option>
                @endforeach
            </select>
            @error('state')<div class="err">{{ $message }}</div>@enderror
        </div>

        <div class="two">
            <div class="field">
                <label for="category">Business category @if ($categoryOptions->isNotEmpty())<span class="req">*</span>@endif</label>
                <select id="category" data-field="categoryId" class="@error('categoryId') is-invalid @enderror" wire:model="categoryId">
                    <option value="">{{ $categoryOptions->isEmpty() ? 'No categories yet' : 'Select category' }}</option>
                    @foreach ($categoryOptions as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
                @error('categoryId')<div class="err">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="field">
            <label for="regPassword">Create password <span class="req">*</span></label>
            <div class="password">
                <input id="regPassword" data-field="password" type="password" class="@error('password') is-invalid @enderror"
                    minlength="8" required wire:model="password" placeholder="At least 8 characters" autocomplete="new-password">
                <button type="button" class="show" data-show="regPassword">SHOW</button>
            </div>
            @error('password')<div class="err">{{ $message }}</div>@enderror
            <div class="hint">Use at least 8 characters. Avoid reusing a password from another website.</div>
        </div>

        <label class="checkline @error('acceptTerms') is-invalid @enderror">
            <input type="checkbox" data-field="acceptTerms" wire:model="acceptTerms">
            <span>I agree to the <a href="{{ route('customer.page', ['slug' => 'seller-terms']) }}" target="_blank" rel="noopener">Partner Terms</a> and <a href="{{ route('customer.page', ['slug' => 'privacy-policy']) }}" target="_blank" rel="noopener">Privacy Policy</a>. I confirm that I am authorised to register this business. <span class="req">*</span></span>
        </label>
        @error('acceptTerms')<div class="err" style="margin:-10px 0 12px">{{ $message }}</div>@enderror

        @if ($otpSent)
            <div class="otpbox show">
                <label for="otp">Enter verification code <span class="req">*</span></label>
                <input id="otp" data-field="otp" class="@error('otp') is-invalid @enderror" inputmode="numeric" maxlength="6"
                    wire:model="otp" placeholder="••••••" autocomplete="one-time-code">
                @error('otp')<div class="err">{{ $message }}</div>@enderror
                <button class="primary" style="margin-top:11px" type="submit" wire:loading.attr="disabled">Verify &amp; continue</button>
                <button class="backlink" type="button" wire:click="backToDetails">← Back to registration</button>
            </div>
        @else
            <button class="primary" type="submit" wire:loading.attr="disabled">Create Vendor Account &nbsp; →</button>
        @endif

        <div class="footnote">You can add more businesses and branches after creating your owner account. Each business may require separate verification and approval.</div>
    </form>
</section>
