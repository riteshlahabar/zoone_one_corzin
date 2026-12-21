{{-- Bank details card, below the KYC documents table. Rendered by
     BankDetailsForm; fields come from the shared crud.form-field partial, so
     the red asterisk, inline message and scroll-to-first-invalid are the kit's. --}}
<div class="card" id="bank-details" data-bank-details>
    <div class="card-header pb-0">
        <h5 class="mb-0">Bank details</h5>
        <p class="f-light mb-0">
            Payouts are transferred to this account.
            @if ($account === null)
                Add it now so your first payout is not held up.
            @elseif ($account->isVerified())
                <span class="badge badge-light-success">Verified</span>
                Changing any detail sends it back for verification.
            @else
                <span class="badge badge-light-warning">Awaiting verification</span>
                Payouts start once ZooneOne has checked it.
            @endif
        </p>
    </div>

    {{-- Leaving a changed IFSC box looks the code up. It is put in capitals here first, so the
         reply never rewrites a box the seller has gone back to. --}}
    {{-- Leaving a box while messages show drops those now corrected; not while a save is running. --}}
    <form wire:submit="submit" novalidate autocomplete="off" x-data
        x-on:change="if ($event.target.id === 'field-ifsc') {
            $wire.set('form.ifsc', $event.target.value.replace(/\s+/g, '').toUpperCase(), false);
            $wire.lookUpIfsc();
        }"
        x-on:change.debounce.300ms="$el.querySelector('[data-crud-error]') && ! $el.querySelector('[type=submit]').disabled && $wire.recheck()">
        <div class="card-body">
            @if ($account !== null)
                <p class="mb-3">
                    Saved account: <strong>{{ $account->masked_account_number }}</strong>
                    · {{ $account->bank_name }} · {{ $account->ifsc }}
                </p>
            @endif

            @foreach ($config->sections as $section)
                <div class="row g-3">
                    @foreach ($section['fields'] as $field)
                        @include('crud.form-field', ['field' => $field])

                        @if ($field->key === 'ifsc')
                            <div class="col-md-6 d-flex align-items-center" role="status" data-ifsc-note>
                                <span wire:loading wire:target="lookUpIfsc">
                                    <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                                    Looking up the bank and branch…
                                </span>
                                <span wire:loading.remove wire:target="lookUpIfsc">{{ $ifscNote }}</span>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endforeach
        </div>

        <div class="card-footer">
            @if ($saved !== null)
                <div class="alert alert-light-success" role="status">{{ $saved }}</div>
            @endif
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="submit">
                <span wire:loading.remove wire:target="submit">{{ $config->submitLabel }}</span>
                <span wire:loading wire:target="submit">Saving…</span>
            </button>
        </div>
    </form>

    {{-- IFSC is shown in capitals while typed; the component saves it in capitals. --}}
    <style>
        [data-bank-details] [data-crud-field="ifsc"] input { text-transform: uppercase; }
    </style>
</div>
