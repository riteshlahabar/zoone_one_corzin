@php use App\Support\Money; @endphp
<div class="container-fluid">
    @include('cuba.layouts.flash')
    @if ($services->isEmpty())
        <div class="card"><div class="card-body">
            <p class="mb-2">You have no services yet. Add one under Catalog first: its name, category and description become the service page.</p>
            @if (Route::has('seller.item.create'))<a class="btn btn-primary" href="{{ route('seller.item.create') }}">Add a service</a>@endif
        </div></div>
    @else
        <div class="card">
            <div class="card-body d-flex gap-3 align-items-end flex-wrap">
                <div style="min-width:280px">
                    <label class="form-label" for="pickService">Service</label>
                    <select id="pickService" class="form-select" wire:model.live="serviceId">
                        @foreach ($services as $option)<option value="{{ $option->id }}">{{ $option->name }} · {{ $option->status->label() }}</option>@endforeach
                    </select>
                </div>
                <p class="f-light f-12 mb-0">Customers can book a service once it is published and has at least one package with a duration.</p>
            </div>
        </div>

        @if ($service)
            <div class="row">
                <div class="col-xl-7">
                    <div class="card">
                        <div class="card-header pb-0"><h5 class="mb-0">Packages</h5></div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead class="bg-light"><tr><th scope="col">Package</th><th scope="col" class="text-end">Price</th><th scope="col">Duration</th><th scope="col">Bookable</th><th scope="col"></th></tr></thead>
                                    <tbody>
                                        @forelse ($service->packages as $package)
                                            <tr>
                                                <td>{{ $package->name }}@if ($package->description)<span class="f-light f-12 d-block">{{ $package->description }}</span>@endif</td>
                                                <td class="text-end">{{ Money::fromPaise((int) $package->price_paise)->format() }}@if ($package->compare_at_price_paise)<del class="f-light f-12 d-block">{{ Money::fromPaise((int) $package->compare_at_price_paise)->format() }}</del>@endif</td>
                                                <td>{{ (new \App\Support\ServiceDuration($package->duration_min_minutes, $package->duration_max_minutes))->label() }}</td>
                                                <td>{{ $package->is_in_stock ? 'Yes' : 'Paused' }}</td>
                                                <td class="text-end"><button type="button" class="btn btn-light btn-sm" wire:click="edit({{ $package->id }})">Edit</button></td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="5" class="text-center f-light">No packages yet.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header pb-0"><h5 class="mb-0">Where and visit fee</h5></div>
                        <form class="card-body" wire:submit="saveOptions" novalidate>
                            <div class="form-check" data-crud-field="atCustomer"><input class="form-check-input" type="checkbox" id="atCustomer" wire:model="atCustomer"><label class="form-check-label" for="atCustomer">I visit the customer's address</label></div>
                            <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="atProvider" wire:model="atProvider"><label class="form-check-label" for="atProvider">Customers come to my place</label></div>
                            @error('atCustomer')<div class="text-danger f-12 mb-2">{{ $message }}</div>@enderror
                            <div data-crud-field="visitFee" style="max-width:220px">
                                <label class="form-label" for="visitFee">Visit fee (₹)</label>
                                <input id="visitFee" type="number" min="0" step="0.01" class="form-control @error('visitFee') is-invalid @enderror" wire:model="visitFee">
                                @error('visitFee')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                <div class="f-light f-12 mt-1">Added only to home visits.</div>
                            </div>
                            <button type="submit" class="btn btn-primary mt-3">Save options</button>
                        </form>
                    </div>
                </div>

                <div class="col-xl-5">
                    <div class="card">
                        <div class="card-header pb-0"><h5 class="mb-0">{{ $editingId ? 'Edit package' : 'Add a package' }}</h5></div>
                        <form class="card-body" wire:submit="savePackage" novalidate>
                            @foreach ([['name', 'Package name', 'text', true], ['price_rupees', 'Price (₹)', 'number', true], ['compare_at_rupees', 'Original price (₹), for a discount badge', 'number', false], ['duration_min_minutes', 'Shortest time (minutes)', 'number', true], ['duration_max_minutes', 'Longest time (minutes)', 'number', true], ['description', 'What is included', 'text', false]] as [$key, $label, $type, $required])
                                <div class="mb-3" data-crud-field="form.{{ $key }}">
                                    <label class="form-label" for="pkg-{{ $key }}">{{ $label }}@if ($required) <span class="text-danger">*</span>@endif</label>
                                    <input id="pkg-{{ $key }}" type="{{ $type }}" @if ($type === 'number') step="any" min="0" @endif class="form-control @error('form.'.$key) is-invalid @enderror" wire:model="form.{{ $key }}">
                                    @error('form.'.$key)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                </div>
                            @endforeach
                            <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="pkg-stock" wire:model="form.is_in_stock"><label class="form-check-label" for="pkg-stock">Customers can book this package</label></div>
                            <p class="f-light f-12">The longest time is what a booking blocks in your calendar.</p>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">Save package</button>
                                @if ($editingId)<button type="button" class="btn btn-light" wire:click="resetForm">Cancel</button>@endif
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>
