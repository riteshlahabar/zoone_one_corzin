{{-- Product / service categories. Row actions do not redirect, so their
     result (such as a blocked delete) is shown here, inside the component. --}}
<div>
    @if ($this->notice !== null)
        <div class="container-fluid">
            <div class="alert alert-light-{{ $this->noticeType }} mb-3" role="alert" data-category-notice>
                <p class="mb-0">{{ $this->notice }}</p>
            </div>
        </div>
    @endif

    @include('crud.table-page', ['config' => $config, 'rows' => $rows])
</div>
