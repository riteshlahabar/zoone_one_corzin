{{-- Store Management → All Stores (requirements 4, 7). Figures come from the database. --}}
<div class="container-fluid">
    @unless ($mayCreate)
        <div class="alert alert-light-{{ $state === 'under_review' ? 'info' : 'warning' }} d-flex flex-wrap align-items-center gap-3" role="status" data-kyc-message>
            <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
            <span class="flex-grow-1">{{ $message }}</span>
            @if ($action && $action[1] !== 'seller.stores.create')
                <a class="btn btn-primary btn-sm" href="{{ route($action[1]) }}">{{ $action[0] }}</a>
            @endif
        </div>
    @endunless

    @if ($rows->isNotEmpty())
        <div class="statgrid">
            <x-panel.stat-card label="Wallet balance across all stores" :value="$walletTotal->format()" icon="fa-wallet"
                tone="success" hint="read-only total; each store has its own wallet and settlements" data-wallet-total />
        </div>
        @include('seller-store::stores.pick-cards')
    @endif

    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h4 class="mb-0">All stores</h4>
                <p class="f-light mb-0">One login for every store. Commission is set by ZooneOne.</p>
            </div>
            @if ($mayCreate)
                <a class="btn btn-primary" href="{{ route('seller.stores.create') }}"><i class="fa-solid fa-plus me-1"></i> Add Store</a>
            @else
                <button type="button" class="btn btn-primary" disabled title="{{ $message }}"><i class="fa-solid fa-plus me-1"></i> Add Store</button>
            @endif
        </div>
        <div class="card-body">
            <div class="table-responsive crud-scroll">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Store</th><th>Categories</th><th class="text-end">Items</th>
                        <th>Commission</th><th class="text-end">Wallet</th><th>Status</th><th class="text-end crud-pinned">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        @php($store = $row['store'])
                        <tr wire:key="store-{{ $store->id }}">
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    @if ($store->logoUrl())
                                        <x-viewer.thumb :src="$store->logoUrl()" :small="$store->smallLogoUrl()" :title="$store->store_name.' logo'" alt="" link-class="flex-shrink-0" width="36" height="36" class="rounded object-fit-cover" loading="lazy" />
                                    @else
                                        <span class="rounded bg-light d-inline-grid flex-shrink-0" style="width:36px;height:36px;place-items:center"><i class="fa-solid fa-store f-light"></i></span>
                                    @endif
                                    <div><span class="crud-clamp f-w-600" title="{{ $store->store_name }}">{{ $store->store_name }}</span><div class="crud-under">{{ $row['type']?->label() ?? '—' }}</div></div>
                                </div>
                            </td>
                            <td>{{ implode(', ', $row['categories']) ?: '—' }}</td>
                            <td class="text-end">{{ $row['listings'] }}</td>
                            <td>{{ $row['commission'] }}</td>
                            <td class="text-end">{{ $row['balance']->format() }}</td>
                            <td>
                                <span class="badge badge-light-{{ $store->status->colour() }}">{{ $store->status->label() }}</span>
                                <span class="badge badge-light-{{ $store->publishState()->colour() }}">{{ $store->publishState()->label() }}</span>
                                {{-- Why ZooneOne stopped it (point 63): the seller sees the reason. --}}
                                @if (! $store->status->canTrade())
                                    <div class="f-12 f-light mt-1" style="max-width:240px">{{ $store->status->sellerNotice() }}@if (filled($store->status_reason)) <br><b>Reason:</b> {{ $store->status_reason }}@endif</div>
                                @endif
                            </td>
                            <td class="crud-pinned">
                                @php($page = route('seller.stores.show', ['id' => $store->id]))
                                <div class="action crud-row-actions" role="group" aria-label="Actions for {{ $store->store_name }}">
                                    <a class="crud-row-action crud-row-action-view" href="{{ $page }}" title="View" aria-label="View"><i class="fa-solid fa-eye" aria-hidden="true"></i></a>
                                    <button type="button" class="crud-row-action crud-row-action-edit" wire:click="openStore({{ $store->id }}, 'edit')" title="Edit" aria-label="Edit"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></button>
                                    @php([$publish, $publishTone] = match (true) {
                                        $store->is_published => ['Unpublish', 'outline-secondary'],
                                        $store->awaitsPublishApproval() => ['Waiting for approval', 'outline-warning'],
                                        default => ['Publish', 'success'],
                                    })
                                    <a class="btn btn-sm btn-{{ $publishTone }} crud-row-publish" href="{{ $page }}#publish" aria-label="{{ $publish }}: {{ $store->store_name }}">{{ $publish }}</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="f-light">You have no stores yet.{{ $mayCreate ? ' Add your first store to start selling.' : '' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>
    </div>

    @if ($offerFor !== null)
        @livewire('seller.marketing.add-offer-popup', ['storeId' => $offerFor])
    @endif
</div>
