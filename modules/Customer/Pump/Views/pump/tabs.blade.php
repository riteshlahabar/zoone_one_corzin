{{-- Facilities, overview, opening hours and reviews of one petrol pump. Expects: $pump, $offer, $families, $tab --}}
@php
    use App\Enums\PumpFacilityStatus;

    $hours = $pump->hours();
    $available = $offer->facilitiesAvailable();
    $labels = array_filter([
        'facilities' => 'Facilities & services',
        'overview' => 'Overview',
        'hours' => $hours === null ? null : 'Opening hours',
        'reviews' => 'Reviews ('.$pump->rating->count.')',
    ]);
@endphp
<div>
    <nav class="tabs" aria-label="Fuel station sections">
        @foreach ($labels as $key => $label)
            <button type="button" @class(['active' => $tab === $key]) wire:click="showTab('{{ $key }}')">{{ $label }}</button>
        @endforeach
    </nav>

    @if ($tab === 'reviews')
        <div class="tab-content" wire:key="tab-reviews">
            <livewire:customer.engagement.open-reviews :seller-id="$pump->isStore ? $pump->id : null" :place-id="$pump->isStore ? null : $pump->id"
                heading="Customer reviews" :review-subject="$pump->name" :key="'reviews-'.$pump->key()" />
        </div>
    @elseif ($tab === 'hours' && $hours !== null)
        <div class="tab-content" wire:key="tab-hours">
            <h3>Opening hours</h3>
            <div class="info-list">
                @if ($pump->isAllDay())
                    <div class="info-item hours"><b>Monday &ndash; Sunday</b><small>{{ \App\Models\PlaceWeeklyHour::ALL_DAY }}</small></div>
                @else
                    @foreach ($hours->week() as $row)
                        <div @class(['info-item', 'hours', 'today' => $row['today']])><b>{{ $row['day'] }}</b><small>{{ $row['label'] }}</small></div>
                    @endforeach
                @endif
            </div>
            <p>Times are India Standard Time.</p>
        </div>
    @elseif ($tab === 'overview')
        <div class="tab-content" wire:key="tab-overview">
            <h3>About this fuel station</h3>
            @if (! $pump->isStore && filled($pump->source->about))
                <p class="about">{{ $pump->source->about }}</p>
            @endif
            <div class="info-list">
                @foreach (array_filter([
                    $families === [] ? null : ['⛽', 'Fuel types', implode(' · ', $families)],
                    ['⌖', 'Area', $pump->areaLabel()],
                    $pump->todayLabel() === null ? null : ['◷', 'Operating hours', $pump->todayLabel()],
                    $available->isEmpty() ? null : ['✓', 'Facilities', $available->map(fn ($row) => $row->facility->label())->implode(' · ')],
                ]) as [$icon, $label, $text])
                    <div class="info-item"><span class="info-icon" aria-hidden="true">{{ $icon }}</span><div><b>{{ $label }}</b><small>{{ $text }}</small></div></div>
                @endforeach
            </div>
        </div>
    @else
        <div class="tab-content" wire:key="tab-facilities">
            <h3>Facilities available at this petrol pump</h3>
            @if ($offer->facilities->isEmpty())
                <p>No facilities are listed yet.</p>
            @else
                <p>Check the amenities available for customers.</p>
                <div class="facility-grid">
                    @foreach ($offer->facilities as $row)
                        @php($here = $row->status === PumpFacilityStatus::Available)
                        <div @class(['facility', 'off' => ! $here])><span class="facility-icon" aria-hidden="true">{{ $row->facility->icon() }}</span>
                            <div><b>{{ $row->facility->label() }}</b><small>{{ $here ? $row->facility->note() : $row->status->label() }}</small></div></div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</div>
