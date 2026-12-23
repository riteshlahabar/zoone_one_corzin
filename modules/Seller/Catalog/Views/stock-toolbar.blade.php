{{-- Stock & price, header buttons of a store that counts stock: save every
     quantity box that was changed, in page order, and the stock file to edit
     and send back with "Upload stock" (the kit's import button). --}}
<button type="button" class="btn btn-primary btn-sm" data-save-all-stock
    x-data="{ changed() { return [...document.querySelectorAll('[data-stock-qty]')].filter((box) => ! box.disabled && box.value !== box.dataset.was).map((box) => ({ id: Number(box.dataset.stockQty), qty: box.value })) } }"
    x-on:click="$wire.saveQuantities(changed())"
    wire:loading.attr="disabled" wire:target="saveQuantity,saveQuantities">
    <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Save all changes
</button>

<div class="btn-group">
    <button class="btn btn-outline-primary btn-sm dropdown-toggle" type="button"
        data-bs-toggle="dropdown" aria-expanded="false">
        <i class="fa-solid fa-file-arrow-down" aria-hidden="true"></i> Download stock
    </button>
    <ul class="dropdown-menu dropdown-menu-end">
        @foreach (\App\Livewire\Crud\ImportHandler::EXTENSIONS as $format)
            <li>
                <button type="button" class="dropdown-item" wire:click="downloadStock('{{ $format }}')"
                    wire:loading.attr="disabled">
                    {{ strtoupper($format) }}
                </button>
            </li>
        @endforeach
    </ul>
</div>
