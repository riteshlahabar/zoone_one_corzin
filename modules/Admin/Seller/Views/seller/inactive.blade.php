{{-- Deactivated sellers, and the ones the sweep will reach next. --}}
<div>
    <div class="container-fluid">
        <div class="row g-3">
            @foreach ([
                ['key' => 'inactive', 'label' => 'Deactivated for inactivity', 'value' => $inactiveCount, 'icon' => 'fa-store-slash', 'tone' => '#fc4438', 'soft' => 'rgba(252,68,56,.12)',
                    'hint' => 'Not trading. Reactivate from the store’s review screen after verifying it.'],
                ['key' => 'at-risk', 'label' => 'Will be deactivated within ' . $warnDays . ' days', 'value' => $atRiskCount, 'icon' => 'fa-hourglass-half', 'tone' => '#e6a417', 'soft' => 'rgba(255,184,41,.18)',
                    'hint' => 'Approved stores whose owner has been away ' . ($days - $warnDays) . '+ days.'],
            ] as $tile)
                <div class="col-md-6">
                    <button type="button" wire:click="showScope('{{ $tile['key'] }}')"
                        class="card h-100 w-100 text-start border-0 zo-idle-tile {{ $scope === $tile['key'] ? 'is-on' : '' }}"
                        style="--tone: {{ $tile['tone'] }}; --soft: {{ $tile['soft'] }}">
                        <div class="card-body d-flex align-items-center gap-3">
                            <div class="zo-idle-icon"><i class="fa-solid {{ $tile['icon'] }}" aria-hidden="true"></i></div>
                            <div>
                                <h3 class="mb-0 zo-idle-value">{{ $tile['value'] }}</h3>
                                <p class="mb-0 f-w-600">{{ $tile['label'] }}</p>
                                <p class="mb-0 f-12 f-light">{{ $tile['hint'] }}</p>
                            </div>
                        </div>
                    </button>
                </div>
            @endforeach
        </div>
        <p class="f-12 f-light mt-2 mb-0">
            <i class="fa-solid fa-circle-info me-1"></i>
            A store is deactivated automatically when its owner has not opened the seller panel for
            {{ $days }} days. The check runs every night at 02:30 IST.
        </p>
    </div>

    @include('crud.table-page', ['config' => $config, 'rows' => $rows])

    <style>
        .zo-idle-tile{border-left:4px solid var(--tone)!important;background:linear-gradient(135deg,var(--soft) 0%,#fff 75%);transition:transform .15s ease,box-shadow .15s ease}
        .zo-idle-tile:hover{transform:translateY(-2px);box-shadow:0 10px 22px var(--soft)}
        .zo-idle-tile.is-on{box-shadow:0 0 0 2px var(--tone)}
        .zo-idle-icon{width:52px;height:52px;flex:none;border-radius:14px;display:grid;place-items:center;font-size:20px;color:#fff;background:var(--tone)}
        .zo-idle-value{color:var(--tone);font-weight:700}
    </style>
</div>
