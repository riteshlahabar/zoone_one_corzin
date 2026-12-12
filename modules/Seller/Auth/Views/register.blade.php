{{-- Vendor registration, client design (multiple stores, requirement 2): one
     seller account — name, mobile, email, password. No business type, category
     or store here: stores are added in the Seller Panel after KYC approval.
     After the details pass, the verification box opens for the code. --}}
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

        @include('seller-auth::partials.input', ['name' => 'email', 'id' => 'email', 'label' => 'Email address', 'type' => 'email', 'placeholder' => 'you@business.com', 'autocomplete' => 'email'])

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

        <div class="footnote">After signing up, complete your KYC once. When it is approved you can add one or more stores — products, food or services — from the Seller Panel.</div>
    </form>
</section>
