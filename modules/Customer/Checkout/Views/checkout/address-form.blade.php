{{--
    Add an address without leaving checkout.

    Required labels carry the shell's red asterisk, every field is wrapped in
    `.field` with `data-field` set to its wire:model name, and each message is
    rendered inline — so chrome.js can scroll to and highlight the first invalid
    one. lat/lng are not asked for: a typed address has no pin, and
    ServiceabilityChecker falls back to the PIN code, which is why that field's
    message says so.
--}}
<div class="newaddress">
    <strong class="ckformhead">Add a new address</strong>

    <div class="ckgrid">
        <div class="field" data-field="form.contact_name">
            <label for="ck-name">Full name<span class="req">*</span></label>
            <input id="ck-name" type="text" wire:model="form.contact_name"
                placeholder="Who is receiving this order">
            @error('form.contact_name')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field" data-field="form.contact_phone">
            <label for="ck-phone">Mobile number<span class="req">*</span></label>
            <input id="ck-phone" type="tel" inputmode="numeric" maxlength="10"
                wire:model="form.contact_phone" placeholder="10-digit mobile number">
            @error('form.contact_phone')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field ckfull" data-field="form.address_line">
            <label for="ck-line">Flat / building / street / area<span class="req">*</span></label>
            <input id="ck-line" type="text" wire:model="form.address_line"
                placeholder="Flat 402, Green Avenue, Wakad">
            @error('form.address_line')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field" data-field="form.city">
            <label for="ck-city">City<span class="req">*</span></label>
            <input id="ck-city" type="text" wire:model="form.city" placeholder="Pune">
            @error('form.city')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field" data-field="form.pincode">
            <label for="ck-pin">PIN code<span class="req">*</span></label>
            <input id="ck-pin" type="text" inputmode="numeric" maxlength="6"
                wire:model="form.pincode" placeholder="411001">
            @error('form.pincode')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field" data-field="form.label">
            <label for="ck-label">Address name<span class="req">*</span></label>
            <select id="ck-label" wire:model="form.label">
                <option value="Home">Home</option>
                <option value="Work">Work</option>
                <option value="Other">Other</option>
            </select>
            @error('form.label')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>
    </div>

    <label class="ckcheck">
        <input type="checkbox" wire:model="form.is_default">
        Make this my default address
    </label>

    <div class="formactions">
        <button type="button" class="btn light" wire:click="hideAddressForm">Cancel</button>
        <button type="button" class="btn primary" wire:click="saveAddress"
            wire:loading.attr="disabled">Save address</button>
    </div>
</div>
