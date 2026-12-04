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
        ['label' => 'Super categories', 'value' => $verticalCount, 'icon' => 'widget', 'route' => 'admin.super-category.index'],
        ['label' => 'Categories', 'value' => $categoryCount, 'icon' => 'file', 'route' => 'admin.category.index'],
        ['label' => 'Pending sellers', 'value' => $pendingCount, 'icon' => 'user', 'route' => 'admin.seller.index'],
        ['label' => 'Approved sellers', 'value' => $sellerCounts[SellerStatus::Approved->value] ?? 0, 'icon' => 'user', 'route' => 'admin.seller.index'],
    ] as $tile)
            <div class="col-xl-3 col-md-6">
                <a href="{{ route($tile['route']) }}" class="text-decoration-none" wire:navigate>
                    <div class="card h-100">
                        <div class="card-body d-flex align-items-center gap-3">
                            <div class="flex-shrink-0">
                                <svg class="stroke-icon" style="width:36px;height:36px">
                                    <use href="{{ asset('assets/svg/icon-sprite.svg#stroke-' . $tile['icon']) }}">
                                    </use>
                                </svg>
                            </div>
                            <div>
                                <h3 class="mb-0">{{ $tile['value'] }}</h3>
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
