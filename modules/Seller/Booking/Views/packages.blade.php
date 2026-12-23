@php use App\Support\Money; @endphp
{{-- Rendered below the seller's service form (ServiceForm), outside its <form>. --}}
<div>
    @if ($notice)<div class="alert alert-success">{{ $notice }}</div>@endif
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
                        @if ($key === 'price_rupees')
                            @include('seller-catalog::receive-line', ['model' => 'form.price_rupees', 'input' => 'pkg-price_rupees', 'for' => 'booking'])
                        @endif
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
</div>
