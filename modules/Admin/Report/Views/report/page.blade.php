{{-- One report: banner, KPI tiles, optional insight panel, then the kit's table
     with sorting, server-side pagination and CSV / XLSX / XLS export. --}}
<div>
    <div class="container-fluid">
        @include('admin::report.partials.header', ['active' => $active, 'windowLabel' => $windowLabel])
        @include('admin::report.partials.kpis', ['kpis' => $kpis])
        @isset($insight)
            @include($insight, $insightData ?? [])
        @endisset
    </div>

    @include('crud.table-page', ['config' => $config, 'rows' => $rows])
</div>
