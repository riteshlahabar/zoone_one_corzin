{{--
    `/places/listed/{id}` — a nearby place the admin added.

    The <main> of the design's place details page, without what we hold no data
    for: rating, reviews and Save. Empty fields are left out. Everything the
    admin typed is echoed with {{ }}; contact links are built by PlaceContact.
    Page CSS is in place.listed-styles, scoped to #listedPlace.

    Expects: $place, $distance, $open (?bool), $openNote, $pins, $related, $hasPincode
--}}
@php
    use App\Places\PlaceContact;
    use App\Support\PlacePhotoUrl;

    $paths = collect([$place->image_path])->merge($place->photos->pluck('path'))->all();
    $photos = array_map(PlacePhotoUrl::orPlaceholder(...), $paths);
    $tel = PlaceContact::tel($place->phone);
    $whatsapp = PlaceContact::whatsapp($place->whatsapp);
    $mail = PlaceContact::mail($place->email);
    $hours = $place->tradingHours();
@endphp
<main id="listedPlace" class="wrap">
    <div class="breadcrumb">
        <a href="{{ route('customer.home') }}" wire:navigate>Home</a> &nbsp;&rsaquo;&nbsp;
        <a href="{{ route('customer.places') }}" wire:navigate>Nearby Places</a> &nbsp;&rsaquo;&nbsp;
        <a href="{{ route('customer.places', ['type' => $place->category->slug]) }}" wire:navigate>{{ $place->category->name }}</a> &nbsp;&rsaquo;&nbsp;
        <b>{{ $place->name }}</b>
    </div>

    <section class="hero">
        <div class="hero-copy">
            <div class="eyebrow">DISCOVER WHAT'S AROUND YOU</div>
            <h1>{{ $place->category->name }} close to home.</h1>
            <p>Explore this place, check useful details and plan your visit with {{ \App\Support\BusinessName::current() }}.</p>
        </div>
        <div class="hero-art"><img src="{{ $photos[0] }}" alt=""></div>
    </section>

    <section class="main-grid">
        <div>
            <div @class(['gallery', 'single' => count($photos) === 1]) x-data="{ photo: @js($photos[0]) }">
                <div class="main-photo"><img src="{{ $photos[0] }}" :src="photo" alt="{{ $place->name }}"></div>
                @if (count($photos) > 1)
                    <div class="thumbs">
                        @foreach ($photos as $index => $url)
                            <button type="button" :class="{ active: photo === $el.dataset.photo }" data-photo="{{ $url }}"
                                x-on:click="photo = $el.dataset.photo" aria-label="Show photo {{ $index + 1 }}">
                                <img src="{{ PlacePhotoUrl::smallOrPlaceholder($paths[$index]) }}" alt="" loading="lazy"></button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="place-title-row">
                <div>
                    <div class="place-type">{{ $place->categoryLabel() }}</div>
                    <h2>{{ $place->name }}</h2>
                </div>
                <span class="verified">&check; LISTED PLACE</span>
            </div>

            <div class="meta">
                @if ($distance !== null)
                    <span>&#8982; {{ $distance }} away</span>
                @endif
                @if ($place->price_range !== null)
                    <span>{{ $place->price_range->symbol() }} &middot; {{ $place->price_range->label() }}</span>
                @endif
                @if ($openNote !== null)
                    <span>&#9719; {{ $openNote }}</span>
                @endif
            </div>

            @if (filled($place->short_description))
                <p class="description">{{ $place->short_description }}</p>
            @endif

            @if (filled($place->facilities))
                <div class="chips">
                    @foreach ($place->facilities as $facility)
                        <span class="chip">{{ $facility }}</span>
                    @endforeach
                </div>
            @endif
        </div>

        <aside class="action-card">
            <h3>Plan your visit</h3>
            <p class="muted">Useful information to help you connect with this place.</p>
            @if ($open !== null)
                <div @class(['status', 'shut' => ! $open])><i></i> {{ $open ? 'Open now' : 'Closed now' }} <span>{{ $openNote }}</span></div>
            @endif
            <a class="action primary" target="_blank" rel="noopener noreferrer"
                href="{{ \App\Places\GoogleMapsLinks::directions($place->lat, $place->lng) }}">Get Directions &#8599;</a>
            @if ($tel !== null)
                <a class="action secondary" href="{{ $tel }}">Call this place</a>
            @endif
            @if ($whatsapp !== null)
                <a class="action outline" target="_blank" rel="noopener noreferrer" href="{{ $whatsapp }}">Enquire on WhatsApp</a>
            @endif
            @if ($mail !== null)
                <a class="action outline" href="{{ $mail }}">Enquire by email</a>
            @endif
            <div class="contact-row">
                <button type="button" x-data data-title="{{ $place->name }}"
                    x-on:click="navigator.share ? navigator.share({ title: $el.dataset.title, url: location.href }).catch(() => {}) : navigator.clipboard.writeText(location.href).then(() => notify('Link copied.'))">&#8599; Share</button>
            </div>
            <p class="muted centred">Please confirm availability and timings with the place before your visit.</p>
        </aside>
    </section>

    <section class="content-grid">
        <div>
            <nav class="tabs" aria-label="Place sections">
                @foreach (\Modules\Customer\Place\Livewire\ListedPlaceDetails::TABS as $key => $label)
                    @if ($key !== 'hours' || $hours !== null)
                        <button type="button" @class(['active' => $tab === $key]) wire:click="showTab('{{ $key }}')">{{ $label }}</button>
                    @endif
                @endforeach
            </nav>

            @if ($tab === 'hours' && $hours !== null)
                <div class="tab-content" wire:key="tab-hours">
                    <h3>Opening hours</h3>
                    <div class="info-list">
                        @foreach ($hours->week() as $row)
                            <div @class(['info-item', 'hours', 'today' => $row['today']])><b>{{ $row['day'] }}</b><small>{{ $row['label'] }}</small></div>
                        @endforeach
                    </div>
                    <p>Times are India Standard Time.</p>
                </div>
            @else
                <div class="tab-content" wire:key="tab-overview">
                    @if (filled($place->about))
                        <h3>About this place</h3>
                        <p class="about">{{ $place->about }}</p>
                    @endif
                    <h3>Place information</h3>
                    <div class="info-list">
                        @foreach (array_filter([
                            ['icon' => '&#10022;', 'label' => 'Category', 'text' => $place->categoryLabel()],
                            $place->price_range === null ? null : ['icon' => '&#8377;', 'label' => 'Price range', 'text' => $place->price_range->label().' · '.$place->price_range->symbol()],
                            ['icon' => '&#8982;', 'label' => 'Area', 'text' => $place->area.', '.$place->city],
                            blank($place->facilities) ? null : ['icon' => '&#10003;', 'label' => 'Facilities', 'text' => implode(' · ', $place->facilities)],
                            ['icon' => '&#9873;', 'label' => 'Address', 'text' => $place->fullAddress()],
                            blank($place->phone) ? null : ['icon' => '&#9742;', 'label' => 'Phone', 'text' => $place->phone],
                            blank($place->email) ? null : ['icon' => '@', 'label' => 'Email', 'text' => $place->email],
                        ]) as $item)
                            {{-- The icon is fixed text from this file, never typed by anyone. --}}
                            <div class="info-item"><span class="info-icon" aria-hidden="true">{!! $item['icon'] !!}</span>
                                <div><b>{{ $item['label'] }}</b><small>{{ $item['text'] }}</small></div></div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <aside class="side-card">
            <h3>Location &amp; directions</h3>
            <div class="map-box">
                <x-map.google style="height:235px" :pins="$pins" :label="'Map of '.$place->name" />
                <div class="map-caption">{{ $place->area }}, {{ $place->city }} {{ $place->pincode }}</div>
            </div>
        </aside>
    </section>

    @if ($related->isNotEmpty())
        <section class="related-section">
            <div class="related-head">
                <div>
                    <div class="eyebrow dark">EXPLORE MORE</div>
                    <h2>Places you may also like</h2>
                </div>
                <a href="{{ route('customer.places') }}" wire:navigate>View nearby places &#8599;</a>
            </div>
            <div class="related">
                @foreach ($related as $other)
                    <a class="related-card" href="{{ \Modules\Customer\Place\Support\PlacePins::url($other) }}" wire:navigate
                        wire:key="related-{{ $other->key() }}">
                        <img src="{{ $other->imageUrl }}" alt="" loading="lazy">
                        <div><b>{{ $other->name }}</b>
                            <small>{{ $other->categoryLabel }}{{ $hasPincode && $other->distanceLabel() !== null ? ' · '.$other->distanceLabel() : '' }}</small></div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</main>

<x-map.scripts />
@include('customer::place.listed-styles')
