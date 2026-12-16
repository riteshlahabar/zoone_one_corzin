{{-- KPI tiles. Each: label, value, icon (Font Awesome), tone, optional hint. --}}
<div class="statgrid">
    @foreach ($kpis as $kpi)
        <x-panel.stat-card :label="$kpi['label']" :value="$kpi['value']" :icon="$kpi['icon']" :tone="$kpi['tone']"
            :hint="$kpi['hint'] ?? null" />
    @endforeach
</div>
