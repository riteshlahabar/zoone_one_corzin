{{-- Report banner + tabs to every other report. $active is a ReportCatalog key. --}}
@php
    $reports = \Modules\Admin\Report\ReportCatalog::all();
    $current = collect($reports)->firstWhere('key', $active);
@endphp
<div class="row">
    <div class="col-12">
        <div class="card panel-hero zo-report-hero">
            <div class="card-body">
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <div class="panel-hero-icon"><i class="fa-solid {{ $current['icon'] }}" aria-hidden="true"></i></div>
                    <div class="flex-grow-1">
                        <p class="mb-1 text-uppercase f-12 f-w-600 panel-hero-sub">Reports</p>
                        <h3 class="mb-1">{{ $current['label'] }}</h3>
                        <p class="mb-0 panel-hero-sub">{{ $subtitle ?? $current['about'] }}</p>
                    </div>
                    @isset($windowLabel)
                        <div class="zo-report-window">
                            <i class="fa-regular fa-calendar me-1" aria-hidden="true"></i>
                            {{ ucfirst($windowLabel) }}
                            <span class="d-block f-12 panel-hero-sub">IST · dd/mm/yyyy</span>
                        </div>
                    @endisset
                </div>
                <nav class="zo-report-tabs mt-3" aria-label="Reports">
                    @foreach ($reports as $report)
                        <a href="{{ route($report['route']) }}" wire:navigate
                            @class(['zo-report-tab', 'is-active' => $report['key'] === $active])>
                            <i class="fa-solid {{ $report['icon'] }} me-1" aria-hidden="true"></i>{{ $report['label'] }}
                        </a>
                    @endforeach
                </nav>
            </div>
        </div>
    </div>
</div>
@include('admin::report.partials.styles')
