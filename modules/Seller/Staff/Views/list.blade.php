{{-- The staff table, with the one thing an owner who hands the panel over must know. --}}
<div>
    <div class="container-fluid">
        <div class="alert alert-light-info d-flex align-items-start gap-2 mb-3" role="note">
            <i class="fa-solid fa-circle-info mt-1" aria-hidden="true"></i>
            <span>Work done by staff does not count as your own visit. Open your panel yourself at least once in {{ $inactivityDays }} days, or your stores are deactivated.</span>
        </div>
    </div>

    @include('crud.table-page', ['config' => $config, 'rows' => $rows])
</div>
