{{-- The bulk reprice panel, opened by the "Change price" bulk button.
     A percentage, not an amount: the ticked rows are different products. --}}
@if ($showPricePanel)
    <div class="card border mb-3">
        <div class="card-body">
            <div class="row g-3 align-items-start">
                <div class="col-md-4" data-crud-field="pricePercent">
                    <label class="form-label" for="bulk-price-percent">
                        Change prices by <span class="text-danger" aria-hidden="true">*</span>
                    </label>
                    <div class="input-group">
                        <input id="bulk-price-percent" type="number" step="0.01" inputmode="decimal"
                            class="form-control @error('pricePercent') is-invalid @enderror"
                            wire:model="pricePercent" placeholder="-10 or 7.5">
                        <span class="input-group-text">%</span>
                    </div>
                    @error('pricePercent')
                        <div class="d-block invalid-feedback">{{ $message }}</div>
                    @enderror
                    <p class="f-light f-12 mb-0 mt-1">
                        Negative cuts, positive raises. Rounded to the paisa on each row.
                    </p>
                </div>

                <div class="col-md-8 d-flex gap-2 align-items-end h-100 pt-md-4">
                    <button type="button" class="btn btn-primary" wire:click="applyBulkPrice"
                        wire:loading.attr="disabled">
                        Reprice {{ $this->selectedCount() }} {{ Str::plural($this->words()->noun, $this->selectedCount()) }}
                    </button>
                    <button type="button" class="btn btn-light" wire:click="closePricePanel">Cancel</button>
                </div>
            </div>
        </div>
    </div>
@endif
