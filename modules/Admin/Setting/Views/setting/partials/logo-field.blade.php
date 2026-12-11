{{-- Business settings → logo. Binds to the component's own $logo, not $form,
     so its error key is `logo`. PNG/JPG/WebP, 1 MB; no SVG (it can carry script).
     A saved logo is locked: no remove control, the button reads "Replace". --}}
<div class="w-100">
    @if ($hasLogo)
        <div class="mb-2">
            <img src="{{ route('customer.brand.logo') }}" alt="Current logo" style="max-height:48px;max-width:180px">
        </div>
    @endif
    @include('crud.image-upload-button', ['id' => 'field-logo', 'model' => 'logo',
        'hasImage' => $hasLogo || $logo !== null, 'invalid' => $errors->has('logo'),
        'accept' => 'image/png,image/jpeg,image/webp'])
    @error('logo')
        <div class="d-block invalid-feedback" data-crud-error>{{ $message }}</div>
    @else
        <small class="form-text f-light d-block">PNG, JPG or WebP, up to 1 MB. Leave empty to keep the current logo.</small>
    @enderror
</div>
