{{-- Menu 10. The tiles and the table below are the same window, read from the
     same repository call, so they cannot disagree. --}}
<div>
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header pb-0">
                        <h4 class="mb-1">Sales report</h4>
                        <p class="f-light mb-0">
                            Delivered orders, {{ $windowLabel }} · dated by delivery, in IST.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            @foreach ([
        ['label' => 'Delivered orders', 'value' => number_format($totals->orders), 'icon' => 'shopping-bag'],
        ['label' => 'GMV', 'value' => $totals->gmv->format(), 'icon' => 'trending-up'],
        ['label' => 'Commission earned', 'value' => $totals->commission->format(), 'icon' => 'tag'],
        ['label' => 'Average order value', 'value' => $totals->averageOrderValue()->format(), 'icon' => 'activity'],
    ] as $tile)
                <div class="col-xl-3 col-md-6">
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
                </div>
            @endforeach
        </div>

        <div class="row mt-3">
            <div class="col-12">
                <div class="card">
                    <div class="card-body d-flex flex-wrap gap-4 align-items-center">
                        <div>
                            <p class="f-light f-12 mb-1">Owed to stores in this window</p>
                            <h5 class="mb-0">{{ $totals->storeShare()->format() }}</h5>
                        </div>
                        <div>
                            <p class="f-light f-12 mb-1">Still in flight now</p>
                            <h5 class="mb-0">
                                {{ $inFlight }} {{ Str::plural('order', $inFlight) }}
                                <a href="{{ route('admin.order.index') }}" class="btn btn-link p-0 f-14"
                                    wire:navigate>view</a>
                            </h5>
                        </div>
                        <p class="f-light f-12 mb-0 ms-auto" style="max-width:38rem">
                            GMV counts delivered orders only — the same rule settlement uses, so
                            these figures and what a store was actually paid can never disagree.
                            In-flight orders are today's pipeline, not revenue, and are outside
                            every figure above.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- The store breakdown, with the kit's sorting, pagination and exports. --}}
    @include('crud.table-page', ['config' => $config, 'rows' => $rows])
</div>
