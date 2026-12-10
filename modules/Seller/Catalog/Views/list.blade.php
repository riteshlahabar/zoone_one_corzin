{{-- The catalog list, with the plan notice above it when publishing is gated. --}}
<div>
    @if ($needsPlan)
        <div class="container-fluid">
            <div class="alert alert-light-warning d-flex align-items-center gap-3 flex-wrap mb-3" role="alert">
                <i class="fa-solid fa-crown fs-4 text-warning" aria-hidden="true"></i>
                <div class="flex-grow-1">
                    <p class="mb-0 f-w-600">Your store is hidden and new items stay drafts until you have an active subscription plan.</p>
                    <p class="mb-0 f-light">Pick a plan and your store, products and drafts go live on the storefront.</p>
                </div>
                <a href="{{ route('seller.subscription.index') }}" class="btn btn-warning btn-sm" wire:navigate>
                    View plans
                </a>
            </div>
        </div>
    @endif

    @include('crud.table-page', ['config' => $config, 'rows' => $rows])

    @include('seller-catalog::plan-popup')
</div>
