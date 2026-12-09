@php
    use App\Enums\SellerStatus;
@endphp
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header pb-0">
                    <h4 class="mb-0">Admin dashboard</h4>
                    <p class="f-light mb-0">{{ \App\Support\IstDate::dateTime(now()) }} IST</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        @foreach ([
        ['label' => 'Super categories', 'value' => $verticalCount, 'icon' => 'fa-layer-group', 'tone' => 'primary', 'route' => 'admin.super-category.index'],
        ['label' => 'Categories', 'value' => $categoryCount, 'icon' => 'fa-tags', 'tone' => 'info', 'route' => 'admin.category.index'],
        ['label' => 'Pending sellers', 'value' => $pendingCount, 'icon' => 'fa-user-clock', 'tone' => 'warning', 'route' => 'admin.seller.index'],
        ['label' => 'Approved sellers', 'value' => $sellerCounts[SellerStatus::Approved->value] ?? 0, 'icon' => 'fa-user-check', 'tone' => 'success', 'route' => 'admin.seller.index'],
    ] as $tile)
            <div class="col-xl-3 col-md-6">
                <a href="{{ route($tile['route']) }}" class="text-decoration-none" wire:navigate>
                    <div class="card h-100 statcard statcard-{{ $tile['tone'] }}">
                        <div class="card-body d-flex align-items-center gap-3">
                            <div class="staticon">
                                <i class="fa-solid {{ $tile['icon'] }}" aria-hidden="true"></i>
                            </div>
                            <div>
                                <h3 class="mb-0 font-{{ $tile['tone'] }}">{{ $tile['value'] }}</h3>
                                <p class="mb-0 f-light">{{ $tile['label'] }}</p>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>


    <div class="row mt-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header pb-0 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Newly registered sellers</h5>
                    <a href="{{ route('admin.seller.index') }}" class="btn btn-outline-primary btn-sm" wire:navigate>All sellers</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col">Store</th>
                                    <th scope="col">Owner</th>
                                    <th scope="col">Vertical</th>
                                    <th scope="col">City</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Registered</th>
                                    <th scope="col" class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($newSellers as $seller)
                                    <tr wire:key="new-seller-{{ $seller->id }}">
                                        <td class="f-w-600">{{ $seller->store_name }}</td>
                                        <td>{{ $seller->owner?->name ?? '—' }}</td>
                                        <td>{{ $seller->superCategory?->name ?? '—' }}</td>
                                        <td>{{ $seller->city }}</td>
                                        <td><span class="badge badge-light-{{ $seller->status->colour() }}">{{ $seller->status->label() }}</span></td>
                                        <td>{{ \App\Support\IstDate::dateTime($seller->created_at) }}</td>
                                        <td class="text-end">
                                            <a href="{{ route('admin.seller.review', ['id' => $seller->id]) }}" class="btn btn-primary btn-xs" wire:navigate>
                                                {{ $seller->status === SellerStatus::Pending ? 'Review' : 'Open' }}
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center py-4 f-light">No sellers have registered yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    {{-- Tones are the Cuba palette's primary/info/warning/success (the values
         its font-* classes resolve to), so the cards sit in the panel's theme. --}}
    <style>
        .statcard{border:0;border-left:4px solid var(--tone);background:linear-gradient(135deg,var(--tone-soft) 0%,#fff 70%);transition:transform .15s ease,box-shadow .15s ease}
        .statcard:hover{transform:translateY(-3px);box-shadow:0 10px 24px var(--tone-soft)}
        .statcard-primary{--tone:#7366ff;--tone-soft:rgba(115,102,255,.14)}
        .statcard-info{--tone:#40b8f5;--tone-soft:rgba(64,184,245,.14)}
        .statcard-warning{--tone:#ffb829;--tone-soft:rgba(255,184,41,.16)}
        .statcard-success{--tone:#65c15c;--tone-soft:rgba(101,193,92,.15)}
        .staticon{width:56px;height:56px;flex:none;border-radius:16px;display:grid;place-items:center;font-size:22px;color:#fff;background:var(--tone);box-shadow:0 6px 14px var(--tone-soft)}
        body.dark-only .statcard{background:linear-gradient(135deg,var(--tone-soft) 0%,transparent 70%)}
    </style>

    <div class="row mt-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header pb-0">
                    <h5 class="mb-0">Sellers by status</h5>
                </div>
                <div class="card-body">
                    @foreach (SellerStatus::cases() as $status)
                        <span class="badge badge-light-{{ $status->colour() }} f-14 me-2">
                            {{ $status->label() }}: {{ $sellerCounts[$status->value] ?? 0 }}
                        </span>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
