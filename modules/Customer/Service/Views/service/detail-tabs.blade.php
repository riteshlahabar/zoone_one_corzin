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
                    <strong>{{ \App\Support\Money::fromPaise((int) $option->price_paise)->format() }}
                        @if ($option->compare_at_price_paise) <del>{{ \App\Support\Money::fromPaise((int) $option->compare_at_price_paise)->format() }}</del> @endif
                    </strong>
                    <button type="button" wire:click="selectPackage({{ (int) $option->id }})">
                        {{ (int) $option->id === (int) $package->id ? 'Selected' : 'Select' }}</button>
                </div>
            @endforeach
        </div>
    </div>
@elseif ($tab === 'about')
    <div class="tab-content">
        <h3>What this service includes</h3>
        <p>{{ $service->description ?: 'The provider will confirm the exact inclusions for your chosen package.' }}</p>
        <h3>How it works</h3>
        <p>Choose a package, pick a date and time, confirm where the service happens, and send the booking.
            The provider accepts it, does the job, and you pay them after the service.</p>
    </div>
@else
    <div class="tab-content">
        <h3>Customer reviews</h3>
        @forelse ($reviews as $review)
            <div class="review">
                <div class="review-top">
                    <span>{{ str_repeat('★', (int) $review->rating) }}{{ str_repeat('☆', 5 - (int) $review->rating) }} &nbsp; {{ $review->customer?->name }}</span>
                    <span>{{ \App\Support\IstDate::date($review->created_at) }}</span>
                </div>
                <p>{{ $review->body }}</p>
            </div>
        @empty
            <p>No reviews yet. Be the first to book and review this provider.</p>
        @endforelse
    </div>
@endif
