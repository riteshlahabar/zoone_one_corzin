{{-- Saved addresses for a home visit. Expects: $addresses, $addressId --}}
<div class="section">
    <div class="section-title"><h3>Service address <span class="req">*</span></h3><span>Where should the provider come?</span></div>
    <div class="addresses" data-field="addressId">
        @forelse ($addresses as $address)
            <label class="address {{ (int) $addressId === (int) $address->id ? 'selected' : '' }}">
                <input type="radio" value="{{ $address->id }}" wire:model.live="addressId">
                <div class="address-icon">&#8982;</div>
                <div class="address-main"><strong>{{ $address->label }} &middot; {{ $address->city }}</strong><p>{{ $address->summary() }}</p></div>
            </label>
        @empty
            <div class="address">
                <div class="address-icon">&#8982;</div>
                <div class="address-main"><strong>No saved address yet</strong><p>Add one to book a home visit.</p></div>
            </div>
        @endforelse
    </div>
    @error('addressId') <span class="field-error">{{ $message }}</span> @enderror
    @if (Route::has('customer.account.addresses'))
        <p style="margin:10px 0 0;font-size:11px"><a href="{{ route('customer.account.addresses') }}" wire:navigate style="color:var(--purple);font-weight:800">Add or edit addresses &#8599;</a></p>
    @endif
</div>
