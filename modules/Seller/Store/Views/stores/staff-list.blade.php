{{-- The store switcher of a staff user: only the shops the owner ticked. --}}
<div class="container-fluid">
    @if ($rows->isEmpty())
        <div class="card"><div class="card-body f-light">No shop is given to you yet. Ask the account owner.</div></div>
    @else
        <p class="f-light">Choose the shop you want to work in.</p>
        @include('seller-store::stores.pick-cards')
    @endif

    @if ($offerFor !== null)
        @livewire('seller.marketing.add-offer-popup', ['storeId' => $offerFor])
    @endif
</div>
