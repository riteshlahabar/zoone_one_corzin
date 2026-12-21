{{-- "Your details" card on the Account status screen. Rendered by OwnDetailsForm. --}}
<div class="card" data-own-details>
    <div class="card-header pb-0">
        <h5 class="mb-0">{{ $config->title }}</h5>
        <p class="f-light mb-0">Correct your name, login email or mobile number here.</p>
    </div>
    <form wire:submit="submit" novalidate>
        <div class="card-body">
            <div class="row g-3">
                @foreach ($config->allFields() as $field)
                    @include('crud.form-field', ['field' => $field])
                @endforeach
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="submit">
                <span wire:loading.remove wire:target="submit">{{ $config->submitLabel }}</span>
                <span wire:loading wire:target="submit">Saving…</span>
            </button>
        </div>
    </form>
</div>
