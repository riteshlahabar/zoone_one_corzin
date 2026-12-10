{{-- Marketplace categories card, below Account → Profile. Rendered by
     MarketplaceCategoriesForm; the field comes from crud.form-field, so the
     red asterisk, inline message and scroll-to-first-invalid are the kit's. --}}
<div class="card" id="marketplace-categories">
    <div class="card-header pb-0">
        <h5 class="mb-0">{{ $config->title }}</h5>
        <p class="f-light mb-0">
            The ZooneOne categories your store sells in. Your own product and service
            categories link to one of these. Keep at least one.
        </p>
    </div>

    <form wire:submit="submit" novalidate>
        <div class="card-body">
            @foreach ($config->sections as $section)
                <div class="row g-3">
                    @foreach ($section['fields'] as $field)
                        @include('crud.form-field', ['field' => $field])
                    @endforeach
                </div>
            @endforeach
        </div>

        <div class="card-footer">
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="submit">
                <span wire:loading.remove wire:target="submit">{{ $config->submitLabel }}</span>
                <span wire:loading wire:target="submit">Saving…</span>
            </button>
        </div>
    </form>
</div>
