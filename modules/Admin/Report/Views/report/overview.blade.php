@php
    use App\Support\Money;
    $max = max(1, collect($series)->max(fn ($d) => max($d['gmv'], $d['commission'] + $d['subscriptions'])));
    $every = max(1, (int) ceil(count($series) / 10));
@endphp
<div class="container-fluid">
    @include('admin::report.partials.header', ['active' => 'overview', 'windowLabel' => $windowLabel])

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div class="btn-group" role="group" aria-label="Window">
            @foreach ($ranges as $key => $label)
                <button type="button" wire:click="$set('range', '{{ $key }}')"
                    @class(['btn btn-sm', 'btn-primary' => $range === $key, 'btn-outline-primary' => $range !== $key])>
                    {{ $label }}
                </button>
            @endforeach
        </div>
        @if ($pendingPlans > 0)
            <a href="{{ route('admin.subscription.index', ['f' => ['status' => 'pending']]) }}" class="btn btn-sm btn-warning" wire:navigate>
                <i class="fa-solid fa-clock me-1"></i> {{ $pendingPlans }} plan {{ Str::plural('request', $pendingPlans) }} awaiting payment check
            </a>
        @endif
    </div>

    @include('admin::report.partials.kpis', ['kpis' => $kpis])

    <div class="row g-3 mt-1">
        <div class="col-12">
            <div class="card">
                <div class="card-header pb-0 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="mb-0 zo-panel-title">Daily trend</h5>
                    <div class="zo-legend f-12 f-light d-flex gap-3">
                        <span><i style="background:#7366ff"></i>GMV</span>
                        <span><i style="background:#54ba4a"></i>Platform revenue</span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="zo-bar-chart" role="img" aria-label="Daily GMV and platform revenue">
                        @foreach ($series as $day)
                            @php $rev = $day['commission'] + $day['subscriptions']; @endphp
                            <div class="zo-bar d-flex flex-row align-items-end gap-1"
                                title="{{ $day['day']->format('d-m-Y') }} · GMV {{ Money::fromPaise($day['gmv'])->format() }} · Revenue {{ Money::fromPaise($rev)->format() }}">
                                <span class="seg-gmv flex-fill" style="height: {{ round($day['gmv'] * 100 / $max, 2) }}%"></span>
                                <span class="seg-rev flex-fill" style="height: {{ round($rev * 100 / $max, 2) }}%;border-radius:4px 4px 0 0"></span>
                            </div>
                        @endforeach
                    </div>
                    <div class="d-flex justify-content-between f-12 f-light mt-2">
                        @foreach ($series as $i => $day)
                            @if ($i % $every === 0)
                                <span>{{ $day['day']->format('d-m') }}</span>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        @foreach ([['title' => 'Top stores by GMV', 'rows' => $topStores, 'name' => 'store_name', 'sub' => 'city', 'value' => 'gmv_paise', 'link' => 'admin.report.sales'],
                   ['title' => 'Top products by revenue', 'rows' => $topItems, 'name' => 'name', 'sub' => 'seller.store_name', 'value' => 'revenue_paise', 'link' => 'admin.report.products']] as $panel)
            @php $top = max(1, (int) $panel['rows']->max($panel['value'])); @endphp
            <div class="col-xl-6">
                <div class="card h-100">
                    <div class="card-header pb-0 d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 zo-panel-title">{{ $panel['title'] }}</h5>
                        <a href="{{ route($panel['link']) }}" class="f-12" wire:navigate>Full report →</a>
                    </div>
                    <div class="card-body">
                        @forelse ($panel['rows'] as $i => $row)
                            <div class="d-flex align-items-center gap-3 {{ $loop->last ? '' : 'mb-3' }}">
                                <div class="zo-rank">{{ $i + 1 }}</div>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="d-flex justify-content-between">
                                        <span class="f-w-600 text-truncate">{{ data_get($row, $panel['name']) }}</span>
                                        <span class="f-w-600">{{ Money::fromPaise((int) data_get($row, $panel['value']))->format() }}</span>
                                    </div>
                                    <p class="f-12 f-light mb-1">{{ data_get($row, $panel['sub']) }}</p>
                                    <div class="zo-meter"><span style="width: {{ round((int) data_get($row, $panel['value']) * 100 / $top) }}%"></span></div>
                                </div>
                            </div>
                        @empty
                            <p class="f-light mb-0 text-center py-4">Nothing delivered in this window yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <h5 class="mt-4 mb-3 zo-panel-title">All reports</h5>
    <div class="row g-3">
        @foreach (\Modules\Admin\Report\ReportCatalog::all() as $report)
            @continue($report['key'] === 'overview')
            <div class="col-xl-4 col-md-6">
                <a href="{{ route($report['route']) }}" class="text-decoration-none" wire:navigate>
                    <div class="card h-100 zo-report-card">
                        <div class="card-body d-flex gap-3 align-items-start zo-tone-{{ $report['tone'] }}">
                            <div class="zo-kpi-icon"><i class="fa-solid {{ $report['icon'] }}" aria-hidden="true"></i></div>
                            <div>
                                <h6 class="mb-1">{{ $report['label'] }}</h6>
                                <p class="f-light mb-0 f-13">{{ $report['about'] }}</p>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
</div>
