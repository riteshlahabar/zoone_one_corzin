{{-- Deactivated sellers, and the ones the sweep will reach next. --}}
<div>
    <div class="container-fluid">
        <div class="statgrid mb-0">
            @foreach ([
                ['key' => 'inactive', 'label' => 'Deactivated for inactivity', 'value' => $inactiveCount, 'icon' => 'fa-store-slash', 'tone' => 'danger',
                    'hint' => 'Not trading. Reactivate from the store’s review screen after verifying it.'],
                ['key' => 'at-risk', 'label' => 'Will be deactivated within ' . $warnDays . ' days', 'value' => $atRiskCount, 'icon' => 'fa-hourglass-half', 'tone' => 'warning',
                    'hint' => 'Approved stores whose owner has been away ' . ($days - $warnDays) . '+ days.'],
            ] as $tile)
                <x-panel.stat-card :label="$tile['label']" :value="$tile['value']" :icon="$tile['icon']" :tone="$tile['tone']"
                    :hint="$tile['hint']" wire:click="showScope('{{ $tile['key'] }}')"
                    aria-pressed="{{ $scope === $tile['key'] ? 'true' : 'false' }}" />
            @endforeach
        </div>
        <p class="f-12 f-light mt-2 mb-3">
            <i class="fa-solid fa-circle-info me-1"></i>
            A store is deactivated automatically when its owner has not opened the seller panel for
            {{ $days }} days. The check runs every night at 02:30 AM IST.
        </p>
    </div>

    @include('crud.table-page', ['config' => $config, 'rows' => $rows])
</div>
