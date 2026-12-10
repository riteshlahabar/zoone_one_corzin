{{-- Home banner form → link type. Live, so the matching store / category / offer / URL field appears.
     The label, asterisk and inline error come from crud.form-field. --}}
<select id="field-link_type" class="form-select @error('form.link_type') is-invalid @enderror" wire:model.live="form.link_type">
    @foreach (\App\Enums\HomeBannerLinkType::options() as $value => $label)
        <option value="{{ $value }}">{{ $label }}</option>
    @endforeach
</select>
