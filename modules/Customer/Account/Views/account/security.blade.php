{{--
    Account → Security. Content from the <main> of
    `zoone_one_customer_security.html`. The design's two-step, mobile and email
    verification rows and its alert toggles are not here: nothing backs them.
    Expects: $customer, $tracked, $devices
--}}
<main id="account-security" class="accountpage">
    <div class="wrap">
        <div class="breadcrumb">
            <a href="{{ route('customer.home') }}">Home</a> &nbsp;/&nbsp;
            <a href="{{ route('customer.account.dashboard') }}">My Account</a> &nbsp;/&nbsp; <b>Security</b>
        </div>

        <div class="accountlayout">
            @include('customer::account.sidebar', ['customer' => $customer])

            <div class="accountbody">
                <div class="pagehead">
                    <div>
                        <h1>Security</h1>
                        <p>Keep your {{ \App\Support\BusinessName::current() }} account protected and manage where you are signed in.</p>
                    </div>
                </div>

                <div class="accounthero">
                    <div>
                        <div class="kicker">ACCOUNT PROTECTION</div>
                        <h2>Your account security overview</h2>
                        <p>Change your password regularly and sign out of any device you do not recognise.</p>
                    </div>
                </div>

                <div class="sec-grid">
                    <div class="panel">
                        <div class="panelhead">
                            <div>
                                <h2>Password</h2>
                                <p class="sub">Use a unique password you do not use on other websites.</p>
                            </div>
                        </div>
                        <form wire:submit="changePassword">
                            <div class="field" data-field="currentPassword">
                                <label for="sec-current">Current password<span class="req">*</span></label>
                                <input id="sec-current" type="password" wire:model="currentPassword" autocomplete="current-password">
                                @error('currentPassword')
                                    <span class="field-error">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="field" data-field="password">
                                <label for="sec-new">New password<span class="req">*</span></label>
                                <input id="sec-new" type="password" wire:model="password" autocomplete="new-password">
                                <span class="hint">At least 8 characters.</span>
                                @error('password')
                                    <span class="field-error">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="field" data-field="passwordConfirmation">
                                <label for="sec-new2">Repeat new password<span class="req">*</span></label>
                                <input id="sec-new2" type="password" wire:model="passwordConfirmation" autocomplete="new-password">
                                @error('passwordConfirmation')
                                    <span class="field-error">{{ $message }}</span>
                                @enderror
                            </div>
                            <button type="submit" class="btn primary" wire:loading.attr="disabled">Change password</button>
                        </form>
                    </div>

                    <div class="panel">
                        <div class="panelhead">
                            <div>
                                <h2>Active sessions</h2>
                                <p class="sub">Devices that are currently signed in to your account.</p>
                            </div>
                            @if ($tracked)
                                <span class="pill">{{ $devices->count() }} active</span>
                            @endif
                        </div>

                        @if (! $tracked)
                            <p class="sub">Device tracking is not switched on for this site, so other sessions cannot be listed here.</p>
                        @else
                            @foreach ($devices as $device)
                                <div class="sec-device" wire:key="device-{{ $loop->index }}">
                                    <div class="ico" aria-hidden="true">&#9635;</div>
                                    <div>
                                        <strong>{{ $device['device'] }}</strong>
                                        <small>{{ $device['ip'] }} &middot; last active {{ $device['seen'] }} IST</small>
                                    </div>
                                    @if ($device['current'])
                                        <span class="pill">THIS DEVICE</span>
                                    @endif
                                </div>
                            @endforeach
                        @endif

                        <form class="sec-signout" wire:submit="signOutOthers">
                            <div class="subhead">Sign out from other devices</div>
                            <p class="sub">Ends every other session and forgets "remember me" on other devices.</p>
                            <div class="field" data-field="signOutPassword">
                                <label for="sec-signout">Your password<span class="req">*</span></label>
                                <input id="sec-signout" type="password" wire:model="signOutPassword" autocomplete="current-password">
                                @error('signOutPassword')
                                    <span class="field-error">{{ $message }}</span>
                                @enderror
                            </div>
                            <button type="submit" class="btn ghost" wire:loading.attr="disabled">Sign out other devices</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

@push('styles')
    <style>
        .sec-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px;margin-top:16px}
        .sec-grid form .field{margin-bottom:12px}
        .sec-grid .hint{font-size:12px;color:var(--muted)}
        .sec-device{display:flex;align-items:center;gap:11px;padding:11px 0;border-top:1px solid var(--line)}
        .sec-device .ico{height:36px;width:36px;border-radius:var(--radius-sm);background:var(--purple-soft);color:var(--purple);display:grid;place-items:center}
        .sec-device strong{display:block;font-size:14px;color:var(--navy)}
        .sec-device small{font-size:12px;color:var(--muted)}
        .sec-device .pill{margin-left:auto}
        .sec-signout{border-top:1px solid var(--line);margin-top:12px;padding-top:14px}
        .sec-signout .subhead{font-weight:800;color:var(--navy);font-size:14px}
        @media (max-width:860px){.sec-grid{grid-template-columns:1fr}}
    </style>
@endpush
