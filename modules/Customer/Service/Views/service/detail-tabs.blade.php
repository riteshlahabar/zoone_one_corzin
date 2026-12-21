{{-- Packages, about and reviews tabs of the service page. --}}
@if ($tab === 'packages')
    <div class="tab-content">
        <h3>Choose the right package</h3>
        <div class="package-list">
            @foreach ($service->packages as $option)
                @php($optionDuration = new \App\Support\ServiceDuration($option->duration_min_minutes, $option->duration_max_minutes))
                <div class="package {{ (int) $option->id === (int) $package->id ? 'chosen' : '' }}">
                    <div>
                        <h4>{{ $option->name }}</h4>
                        <p>{{ $option->description ? $option->description.' · ' : '' }}{{ $optionDuration->label() }}</p>
                    </div>
                    <strong>@include('customer::catalog.price-tag', ['tag' => \App\Support\PriceTag::forService($service, $option)])</strong>
                    <button type="button" wire:click="selectPackage({{ (int) $option->id }})">
                        {{ (int) $option->id === (int) $package->id ? 'Selected' : 'Select' }}</button>
                </div>
            @endforeach
        </div>
    </div>
@elseif ($tab === 'about')
    <div class="tab-content">
        <h3>What this service includes</h3>
        <p style="white-space:pre-line">{{ $service->description ?: 'The provider will confirm the exact inclusions for your chosen package.' }}</p>
        {{-- The subcategory's dynamic attributes as the provider filled them; empty ones are left out. --}}
        @php($specs = $service->specificationRows())
        @if ($specs !== [])
            <h3>Service details</h3>
            <dl class="specs">
                @foreach ($specs as $spec)
                    <div><dt>{{ $spec['label'] }}</dt><dd>{{ $spec['value'] }}</dd></div>
                @endforeach
            </dl>
        @endif
        <h3>How it works</h3>
        <p>Choose a package, pick a date and time, confirm where the service happens, and send the booking.
            The provider accepts it and does the job. You pay online when booking or pay them after the service.</p>
    </div>
@else
    <div class="tab-content">
        <h3>Customer reviews</h3>
        @include('customer::catalog.reviews-panel', [
            'seller' => $service->seller, 'noun' => 'service', 'name' => $service->name, 'verified' => 'Verified booking', 'after' => 'your booking is completed',
        ])
    </div>
@endif
