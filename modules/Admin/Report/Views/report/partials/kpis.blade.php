{{-- KPI tiles. Each: label, value, icon (Font Awesome), tone, optional hint. --}}
<div class="row g-3 mb-1">
    @foreach ($kpis as $kpi)
        <div class="{{ $kpiColumn ?? 'col-xl-3 col-md-6' }}">
            <div class="card h-100 zo-kpi zo-tone-{{ $kpi['tone'] }}">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="zo-kpi-icon"><i class="fa-solid {{ $kpi['icon'] }}" aria-hidden="true"></i></div>
                    <div class="min-w-0">
                        <p class="mb-1 f-light f-12 text-uppercase f-w-600">{{ $kpi['label'] }}</p>
                        <h4 class="mb-0 zo-kpi-value">{{ $kpi['value'] }}</h4>
                        @if (! empty($kpi['hint']))
                            <p class="mb-0 f-12 f-light mt-1">{{ $kpi['hint'] }}</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
