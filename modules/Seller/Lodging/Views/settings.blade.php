{{-- Lodging → Settings: what is still missing before customers can book, then
     the form. Expects: $config (FormConfig), $missing (list of steps) --}}
<div>
    @if ($missing !== [])
        <div class="container-fluid">
            <div class="alert alert-light-warning mb-3" role="status" data-lodging-missing>
                <p class="mb-1 f-w-600">Customers cannot book your rooms yet:</p>
                <ul class="mb-0 ps-3" style="list-style: disc">@foreach ($missing as $step)<li>{{ $step }}</li>@endforeach</ul>
            </div>
        </div>
    @endif

    @include('crud.form-page', ['config' => $config])
</div>
