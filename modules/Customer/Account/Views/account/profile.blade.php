{{--
    Account → My Profile. Content only, from the <main> of
    `zoone_one_customer_profile.html`.

    The design's date-of-birth, gender, city and pincode boxes are absent:
    `users` has no such columns and nothing in the marketplace reads them. The
    verification side panel is replaced by the one real thing this screen can
    say about contact details — whether a phone number is on the account.
--}}
<main id="account-profile" class="accountpage">
    <div class="wrap">
        <div class="breadcrumb">
            <a href="{{ route('customer.home') }}">Home</a> &nbsp;/&nbsp;
            @if (Route::has('customer.account.dashboard'))
                <a href="{{ route('customer.account.dashboard') }}">My Account</a> &nbsp;/&nbsp;
            @endif
            <b>My Profile</b>
        </div>

        <div class="accountlayout">
            @include('customer::account.sidebar', ['customer' => $customer])

            <div class="accountbody">
                <div class="pagehead">
                    <div>
                        <h1>My Profile</h1>
                        <p>Manage the name, email and phone number on your {{ \App\Support\BusinessName::current() }} account.</p>
                    </div>
                    @unless ($editing)
                        <button type="button" class="btn ghost" wire:click="edit">Edit profile</button>
                    @endunless
                </div>

                <div class="profilegrid">
                    <div class="panelstack">
                        <div class="panel">
                            <div class="panelhead">
                                <div>
                                    <h2>Personal information</h2>
                                    <p class="sub">These are your login details. Delivery addresses are
                                        kept separately in your address book.</p>
                                </div>
                            </div>

                            <form wire:submit="save" novalidate>
                                <div class="formgrid">
                                    <div class="field" data-field="name">
                                        <label for="pf-name">Your name<span class="req">*</span></label>
                                        <input id="pf-name" type="text" wire:model="name"
                                            autocomplete="name" @disabled(! $editing)>
                                        @error('name')
                                            <span class="field-error">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    <div class="field" data-field="email">
                                        <label for="pf-email">Email address<span class="req">*</span></label>
                                        <input id="pf-email" type="email" wire:model="email"
                                            autocomplete="email" @disabled(! $editing)>
                                        <span class="hint">You sign in with this address.</span>
                                        @error('email')
                                            <span class="field-error">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    <div class="field" data-field="phone">
                                        <label for="pf-phone">Mobile number</label>
                                        <div class="phonerow">
                                            <span class="prefix">+91</span>
                                            <input id="pf-phone" type="tel" inputmode="numeric"
                                                maxlength="10" wire:model="phone"
                                                autocomplete="tel-national" @disabled(! $editing)>
                                        </div>
                                        <span class="hint">Optional. Used for order and delivery updates.</span>
                                        @error('phone')
                                            <span class="field-error">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                @if ($editing)
                                    <div class="subhead">Change password</div>
                                    <p class="sub">Leave these three boxes empty to keep your current
                                        password.</p>

                                    <div class="formgrid pwgrid">
                                        <div class="field" data-field="currentPassword">
                                            <label for="pf-current">Current password</label>
                                            <input id="pf-current" type="password"
                                                wire:model="currentPassword" autocomplete="current-password">
                                            @error('currentPassword')
                                                <span class="field-error">{{ $message }}</span>
                                            @enderror
                                        </div>

                                        <div class="field" data-field="password">
                                            <label for="pf-password">New password</label>
                                            <input id="pf-password" type="password" wire:model="password"
                                                autocomplete="new-password">
                                            <span class="hint">At least 8 characters.</span>
                                            @error('password')
                                                <span class="field-error">{{ $message }}</span>
                                            @enderror
                                        </div>

                                        <div class="field" data-field="passwordConfirmation">
                                            <label for="pf-password2">Repeat new password</label>
                                            <input id="pf-password2" type="password"
                                                wire:model="passwordConfirmation" autocomplete="new-password">
                                            @error('passwordConfirmation')
                                                <span class="field-error">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="savebar">
                                        <button type="button" class="btn light" wire:click="cancel">Cancel</button>
                                        <button type="submit" class="btn primary"
                                            wire:loading.attr="disabled">Save changes</button>
                                    </div>
                                @endif
                            </form>

                            <p class="notice"><b>Privacy note:</b> your details are used only to run your
                                {{ \App\Support\BusinessName::current() }} account, your orders and the messages about them.</p>
                        </div>
                    </div>

                    <div class="panelstack">
                        <div class="panel">
                            <div class="panelhead">
                                <div>
                                    <h2>Contact details</h2>
                                    <p class="sub">What we can reach you on</p>
                                </div>
                            </div>
                            <div class="sideitem">
                                <div class="ico" aria-hidden="true">&#9993;</div>
                                <div>
                                    <strong>Email address</strong>
                                    <small>{{ $customer->email }}</small>
                                </div>
                            </div>
                            <div class="sideitem">
                                <div class="ico" aria-hidden="true">&#9742;</div>
                                <div>
                                    <strong>Mobile number</strong>
                                    <small>{{ $customer->phone ? '+91 '.$customer->phone : 'Not added yet' }}</small>
                                </div>
                            </div>
                        </div>

                        <div class="panel">
                            <div class="panelhead">
                                <div>
                                    <h2>Delivery addresses</h2>
                                    <p class="sub">{{ $addressCount }}
                                        {{ $addressCount === 1 ? 'address' : 'addresses' }} saved</p>
                                </div>
                            </div>
                            <div class="sideitem">
                                <div class="ico" aria-hidden="true">&#8982;</div>
                                <div>
                                    <strong>{{ $defaultAddress?->label ?? 'No address yet' }}</strong>
                                    <small>{{ $defaultAddress?->summary() ?? 'Add one so checkout can preselect it.' }}</small>
                                </div>
                                @if (Route::has('customer.account.addresses'))
                                    <a class="textlink"
                                        href="{{ route('customer.account.addresses') }}">Manage &rarr;</a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

@include('customer::account.profile-styles')

@push('scripts')
    <script>
        document.addEventListener('profile-saved', function (event) {
            var changed = event.detail && event.detail.changedPassword;

            notify(changed ? 'Profile saved and your password was changed.' : 'Profile saved.');
        });
    </script>
@endpush
