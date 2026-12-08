{{-- The SMTP account the whole marketplace sends from. The saved password is
     never rendered into this page — the field is blank on every load and an
     empty submit keeps whatever is stored. See MailSettingsForm. --}}
<div class="container-fluid">
    @include('cuba.layouts.flash')

    <div class="row">
        <div class="col-xl-7">
            <div class="card">
                <div class="card-header pb-0 d-flex justify-content-between align-items-start gap-3">
                    <div>
                        <h5 class="mb-1">Outgoing mail (SMTP)</h5>
                        <p class="f-light f-12 mb-0">
                            One account for the whole platform. Login codes, order mail and seller
                            notifications all leave through it.
                        </p>
                    </div>
                    <span class="badge badge-light-{{ $isConfigured ? 'success' : 'warning' }} text-nowrap">
                        {{ $isConfigured ? 'Configured' : 'Not configured' }}
                    </span>
                </div>

                <form class="card-body" wire:submit="save" novalidate>
                    <div class="mb-3" data-crud-field="host">
                        <label class="form-label" for="mailHost">
                            SMTP host <span class="text-danger">*</span>
                        </label>
                        <input id="mailHost" class="form-control @error('host') is-invalid @enderror"
                            maxlength="150" wire:model="host" placeholder="smtp.zoho.in" autocomplete="off">
                        @error('host')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row">
                        <div class="col-sm-5 mb-3" data-crud-field="port">
                            <label class="form-label" for="mailPort">
                                Port <span class="text-danger">*</span>
                            </label>
                            <input id="mailPort" type="number" min="1" max="65535"
                                class="form-control @error('port') is-invalid @enderror" wire:model="port">
                            @error('port')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-sm-7 mb-3" data-crud-field="encryption">
                            <label class="form-label" for="mailEncryption">Encryption</label>
                            <select id="mailEncryption"
                                class="form-select @error('encryption') is-invalid @enderror"
                                wire:model="encryption">
                                <option value="tls">TLS — port 587</option>
                                <option value="ssl">SSL — port 465</option>
                                <option value="">None — port 25</option>
                            </select>
                            @error('encryption')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3" data-crud-field="username">
                        <label class="form-label" for="mailUsername">Username</label>
                        <input id="mailUsername" class="form-control @error('username') is-invalid @enderror"
                            maxlength="150" wire:model="username" placeholder="noreply@yourdomain.in"
                            autocomplete="off">
                        <div class="f-light f-12 mt-1">
                            Usually the full mailbox address. Leave blank only for a relay that needs no login.
                        </div>
                        @error('username')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3" data-crud-field="password">
                        <label class="form-label" for="mailPassword">Password</label>
                        <input id="mailPassword" type="password"
                            class="form-control @error('password') is-invalid @enderror" maxlength="200"
                            wire:model="password" autocomplete="new-password"
                            placeholder="{{ $hasStoredPassword ? 'Stored — leave blank to keep it' : 'App password from your mail provider' }}">
                        <div class="f-light f-12 mt-1">
                            @if ($hasStoredPassword)
                                A password is saved and encrypted. It is never shown back here. Leave this
                                blank to keep it, type a new one to replace it.
                            @else
                                Use a provider app password, not the mailbox login, where the provider offers one.
                            @endif
                        </div>
                        @error('password')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <hr class="my-3">

                    <div class="mb-3" data-crud-field="fromAddress">
                        <label class="form-label" for="mailFromAddress">
                            From address <span class="text-danger">*</span>
                        </label>
                        <input id="mailFromAddress" type="email"
                            class="form-control @error('fromAddress') is-invalid @enderror" maxlength="150"
                            wire:model="fromAddress" placeholder="noreply@yourdomain.in" autocomplete="off">
                        <div class="f-light f-12 mt-1">
                            Must be on a domain whose SPF and DKIM records name this provider, or codes
                            will land in spam.
                        </div>
                        @error('fromAddress')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3" data-crud-field="fromName">
                        <label class="form-label" for="mailFromName">
                            From name <span class="text-danger">*</span>
                        </label>
                        <input id="mailFromName" class="form-control @error('fromName') is-invalid @enderror"
                            maxlength="100" wire:model="fromName" placeholder="ZOONE ONE">
                        @error('fromName')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                        Save mail settings
                    </button>
                </form>
            </div>
        </div>

        <div class="col-xl-5">
            {{-- The test is a separate form so saving and testing are separate
                 acts: an operator should be able to re-test without re-saving. --}}
            <div class="card">
                <div class="card-header pb-0">
                    <h5 class="mb-1">Send a test</h5>
                    <p class="f-light f-12 mb-0">
                        Sent in this request, not queued, so the server's own answer reaches this screen.
                    </p>
                </div>
                <form class="card-body" wire:submit="sendTest" novalidate>
                    <div class="mb-3" data-crud-field="testRecipient">
                        <label class="form-label" for="mailTest">
                            Send to <span class="text-danger">*</span>
                        </label>
                        <input id="mailTest" type="email"
                            class="form-control @error('testRecipient') is-invalid @enderror" maxlength="150"
                            wire:model="testRecipient" placeholder="you@example.com">
                        @error('testRecipient')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-outline-primary" wire:loading.attr="disabled"
                        @disabled(! $isConfigured)>
                        <span wire:loading.remove wire:target="sendTest">Send test email</span>
                        <span wire:loading wire:target="sendTest">Sending…</span>
                    </button>
                    @unless ($isConfigured)
                        <div class="f-light f-12 mt-2">Save the SMTP details first.</div>
                    @endunless
                </form>
            </div>

            <div class="card">
                <div class="card-header pb-0">
                    <h5 class="mb-0">One sender, not one per seller</h5>
                </div>
                <div class="card-body">
                    <p class="f-light f-12 mb-2">
                        A login code proves someone is who they say they are to <b>ZOONE ONE</b>, not to a
                        store, so every code leaves through this one account — customers, sellers and
                        administrators alike.
                    </p>
                    <p class="f-light f-12 mb-0">
                        Mail cannot be sent from a seller's own address: SPF and DKIM are published for
                        this platform's domain, so a recipient would treat it as forged. Store-branded
                        order mail keeps this sender and carries the seller's address as the reply-to.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
