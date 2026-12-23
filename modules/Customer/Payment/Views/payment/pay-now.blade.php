<button type="button" class="btn primary" wire:click="pay" wire:loading.attr="disabled" data-pay-now>
    @include('customer::payment.script')
    <span wire:loading.remove>Pay now</span>
    <span wire:loading>Please wait&hellip;</span>
</button>
