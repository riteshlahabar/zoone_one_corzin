{{-- The catalog list, with the plan notice above it when publishing is gated. --}}
<div>
    @if ($needsPlan)
        <div class="container-fluid">
            <div class="alert alert-light-warning d-flex align-items-center gap-3 flex-wrap mb-3" role="alert">
                <i class="fa-solid fa-crown fs-4 text-warning" aria-hidden="true"></i>
                <div class="flex-grow-1">
                    <p class="mb-0 f-w-600">You need an active subscription plan to publish your store.</p>
                    <p class="mb-0 f-light">You can keep adding to your catalog now. Customers see it only while your store is published.</p>
                </div>
                @sellerMay('seller.subscription.index')
                    <a href="{{ route('seller.subscription.index') }}" class="btn btn-warning btn-sm" wire:navigate>
                        View plans
                    </a>
                @endsellerMay
            </div>
        </div>
    @endif

    @include('crud.table-page', ['config' => $config, 'rows' => $rows])

</div>
