{{--
    Account → My Addresses. Content only, from the <main> of
    `zoone_one_customer_addresses.html` plus its modal, which sits after
    </main> in the design and is folded inside this page's single root here.

    The design's STATE and "delivery / visit instructions" boxes are absent:
    `addresses` has no such columns and nothing in the marketplace reads them.
--}}
<main id="account-addresses" class="accountpage">
    <div class="wrap">
        <div class="breadcrumb">
            <a href="{{ route('customer.home') }}">Home</a> &nbsp;/&nbsp;
            @if (Route::has('customer.account.dashboard'))
                <a href="{{ route('customer.account.dashboard') }}">My Account</a> &nbsp;/&nbsp;
            @endif
            <b>My Addresses</b>
        </div>

        <div class="accountlayout">
            @include('customer::account.sidebar', ['customer' => $customer])

            <div class="accountbody">
                <div class="pagehead">
                    <div>
                        <h1>My Addresses</h1>
                        <p>Save your delivery locations so checkout can preselect one.</p>
                    </div>
                    <button type="button" class="btn primary" wire:click="addAddress">
                        &plus; Add new address
                    </button>
                </div>

                <div class="accounthero">
                    <div>
                        <div class="kicker">YOUR SAVED LOCATIONS</div>
                        <h2>One account. All your places.</h2>
                        <p>The address marked default is the one checkout starts with. You can
                            correct or remove any address at any time.</p>
                    </div>
                    <div class="heroicon" aria-hidden="true">&#8982;</div>
                </div>

                @if ($addresses->isEmpty())
                    <div class="emptybook">
                        <strong>No saved addresses yet</strong>
                        Add an address to make checkout quicker.
                    </div>
                @else
                    <div class="cards">
                        @foreach ($addresses as $address)
                            <article class="address" wire:key="address-{{ $address->id }}">
                                <div class="address-top">
                                    <div class="type">
                                        <div class="type-icon" aria-hidden="true">&#8962;</div>
                                        <div>
                                            <strong>{{ $address->label }}</strong>
                                            <small>Delivery address</small>
                                        </div>
                                    </div>
                                    @if ($address->is_default)
                                        <span class="defaultflag">DEFAULT</span>
                                    @endif
                                </div>

                                <div class="address-name">{{ $address->contact_name }}</div>
                                <p>{{ $address->summary() }}</p>
                                <div class="addressphone">&#9742; &nbsp; +91 {{ $address->contact_phone }}</div>

                                <div class="address-actions">
                                    <button type="button" class="textbtn"
                                        wire:click="edit({{ $address->id }})">&#9998; Edit</button>
                                    <button type="button" class="textbtn remove"
                                        wire:click="remove({{ $address->id }})"
                                        wire:confirm="Remove this address from your book?">Remove</button>
                                    @unless ($address->is_default)
                                        <button type="button" class="textbtn"
                                            wire:click="makeDefaultAddress({{ $address->id }})">Set as
                                            default</button>
                                    @endunless
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if ($showForm)
        <div class="modalback" role="dialog" aria-modal="true" aria-labelledby="addr-modal-title">
            <div class="modal">
                <div class="modalhead">
                    <h2 id="addr-modal-title">
                        {{ $editingId === null ? 'Add new address' : 'Edit address' }}
                    </h2>
                    <button type="button" class="close" wire:click="closeForm"
                        aria-label="Close">&times;</button>
                </div>

                <form wire:submit="save">
                    <div class="formgrid">
                        <div class="field" data-field="label">
                            <label for="ad-label">Address label<span class="req">*</span></label>
                            <select id="ad-label" wire:model="label">
                                <option value="Home">Home</option>
                                <option value="Office">Office</option>
                                <option value="Other">Other</option>
                            </select>
                            @error('label')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field" data-field="contactName">
                            <label for="ad-name">Full name<span class="req">*</span></label>
                            <input id="ad-name" type="text" wire:model="contactName"
                                placeholder="Who the delivery is for">
                            @error('contactName')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field full" data-field="addressLine">
                            <label for="ad-line">Flat, building and street<span class="req">*</span></label>
                            <textarea id="ad-line" rows="3" wire:model="addressLine"
                                placeholder="Flat 302, Green View Apartments, Datta Mandir Road, Wakad"></textarea>
                            @error('addressLine')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field" data-field="city">
                            <label for="ad-city">City<span class="req">*</span></label>
                            <input id="ad-city" type="text" wire:model="city" placeholder="Pune">
                            @error('city')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field" data-field="pincode">
                            <label for="ad-pin">Pincode<span class="req">*</span></label>
                            <input id="ad-pin" type="text" inputmode="numeric" maxlength="6"
                                wire:model="pincode" placeholder="411001">
                            @error('pincode')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field" data-field="contactPhone">
                            <label for="ad-phone">Mobile number<span class="req">*</span></label>
                            <div class="phonerow">
                                <span class="prefix">+91</span>
                                <input id="ad-phone" type="tel" inputmode="numeric" maxlength="10"
                                    wire:model="contactPhone" placeholder="10-digit mobile number">
                            </div>
                            @error('contactPhone')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <label class="checkline">
                        <input type="checkbox" wire:model="makeDefault">
                        Make this my default address
                    </label>

                    <div class="modalactions">
                        <button type="button" class="btn light" wire:click="closeForm">Cancel</button>
                        <button type="submit" class="btn primary" wire:loading.attr="disabled">
                            Save address
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</main>

@include('customer::account.addresses-styles')

@push('scripts')
    <script>
        document.addEventListener('address-saved', function () {
            notify('Address saved.');
        });
        document.addEventListener('address-removed', function () {
            notify('Address removed.');
        });
        document.addEventListener('address-default-set', function () {
            notify('Default address updated.');
        });
        document.addEventListener('address-missing', function () {
            notify('That address is no longer in your address book.');
        });
    </script>
@endpush
