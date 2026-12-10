{{-- Business settings → logo. Binds to the component's own $logo, not $form,
     so its error key is `logo`. PNG/JPG/WebP, 1 MB; no SVG (it can carry script). --}}
<div class="w-100">
    @if ($hasLogo && ! $removeLogo)
        <div class="d-flex align-items-center gap-3 mb-2">
            <img src="{{ route('customer.brand.logo') }}" alt="Current logo" style="max-height:48px;max-width:180px">
            <button type="button" class="btn btn-outline-danger btn-xs" wire:click="$set('removeLogo', true)">Remove logo</button>
        </div>
    @elseif ($removeLogo)
        <p class="f-12 text-danger mb-2">The logo will be removed when you save — the default ZOONE ONE logo is shown instead.
            <a href="#" wire:click.prevent="$set('removeLogo', false)">Undo</a></p>
    @endif
    <input id="field-logo" type="file" accept="image/png,image/jpeg,image/webp"
        class="form-control @error('logo') is-invalid @enderror" wire:model="logo">
    @error('logo')
        <div class="d-block invalid-feedback" data-crud-error>{{ $message }}</div>
    @else
        <small class="form-text f-light">PNG, JPG or WebP, up to 1 MB. Leave empty to keep the current logo.</small>
    @enderror
</div>
