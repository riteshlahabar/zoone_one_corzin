{{-- Admin → Settings → Reviews: how the home page's top-rated stores are chosen. --}}
<div class="container-fluid">
    @include('cuba.layouts.flash')

    <div class="row">
        <div class="col-xl-7">
            <div class="card">
                <div class="card-header pb-0">
                    <h5 class="mb-1">Ratings on the home page</h5>
                    <p class="f-light f-12 mb-0">
                        Reviews of 4★ and above go live at once; 1–3★ wait in
                        <a href="{{ route('admin.review.index') }}" wire:navigate>Customer reviews</a> for your decision.
                        Only published reviews count below.
                    </p>
                </div>

                <form class="card-body" wire:submit="save" novalidate>
                    @foreach ([
                        'minAverage' => ['Lowest store average', 'e.g. 4.0 — stores below this are not shown', 'any'],
                        'minReviews' => ['Minimum number of reviews', 'stops one lucky review putting a new store on the home page', '1'],
                        'storeLimit' => ['Stores shown on the home page', 'between 1 and 24', '1'],
                    ] as $field => [$label, $hint, $step])
                        <div class="mb-3" data-crud-field="{{ $field }}">
                            <label class="form-label" for="rs-{{ $field }}">{{ $label }} <span class="text-danger">*</span></label>
                            <input id="rs-{{ $field }}" type="number" step="{{ $step === 'any' ? '0.1' : '1' }}"
                                class="form-control @error($field) is-invalid @enderror" wire:model="{{ $field }}">
                            <small class="f-light">{{ $hint }}</small>
                            @error($field)
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                    @endforeach

                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">Save settings</button>
                </form>
            </div>
        </div>
    </div>
</div>
