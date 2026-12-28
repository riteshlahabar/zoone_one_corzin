{{--
    `/services/category/{category}` — content is the <main> of
    `zoone_one_provider_selection.html`, scoped to #providerSelection. The
    design's experience years and skill tags are replaced by facts the
    domain holds. Each card is one bookable service of this category: its
    name's link covers the card and opens the service's page, its shop's name
    opens the shop's page.
--}}
<main id="providerSelection" class="wrap">
    <div class="breadcrumb">
        <a href="{{ route('customer.home') }}" wire:navigate>Home</a> &nbsp; / &nbsp;
        <a href="{{ route('customer.services') }}" wire:navigate>Services</a> &nbsp; / &nbsp;
        {{ $category->name }} &nbsp; / &nbsp; <b>Choose service</b>
    </div>

    <section class="hero">
        <div>
            <div class="eyebrow">STEP 02 &middot; FIND YOUR PROFESSIONAL</div>
            <h1>Choose the right professional for you</h1>
            <p>Compare trusted providers, ratings and starting prices before you book.</p>
        </div>
        <div class="service-pill"><small>YOUR SELECTED SERVICE</small><strong>{{ $category->name }}</strong></div>
    </section>

    @include('customer::service.steps', ['active' => 2])

    <div class="layout">
        <section>
            <div class="toolbar">
                <div>
                    <h2>Available services{{ $locationLabel ? ' near you' : '' }}</h2>
                    <p>{{ $locationLabel ? $locationLabel.' · ' : '' }}{{ $services->total() }} {{ \Illuminate\Support\Str::plural('service', $services->total()) }} found
                        @if ($locationLabel && $services->total() > 0) <span style="color:#16865b;font-weight:800">&#9679; Available for your area</span> @endif
                    </p>
                </div>
                <div data-field="sort">
                    <label class="sr-only" for="providerSort">Sort services</label>
                    <select class="sort" id="providerSort" wire:model.live="sort">
                        <option value="recommended">Sort: Recommended</option>
                        <option value="rating">Highest rated</option>
                        <option value="price_asc">Price: Low to high</option>
                    </select>
                </div>
            </div>

            <div class="filters">
                <span class="filter-label">FILTER BY</span>
                @foreach (['all' => 'All services', 'top' => 'Top rated', 'today' => 'Available today', 'budget' => 'Budget friendly'] as $key => $label)
                    <button type="button" class="chip {{ $chip === $key ? 'active' : '' }}" wire:click="setChip('{{ $key }}')">{{ $label }}</button>
                @endforeach
            </div>

            <div id="providers">
                @forelse ($services as $service)
                    @php
                        $shop = $service->seller;
                        $rating = $facts['ratings'][(int) $shop->id] ?? null;
                        $distance = $facts['distances'][(int) $shop->id] ?? null;
                    @endphp
                    <article class="provider card-opens" wire:key="service-{{ $service->id }}">
                        <div class="photo">
                            <img src="{{ \App\Support\ItemPhotoUrl::small($service->image_path) ?? asset('assets/customer/placeholder.svg') }}" alt="{{ $service->name }}" loading="lazy">
                            <span class="verified">&check; VERIFIED</span>
                        </div>
                        <div>
                            <div class="pname"><h3><a class="card-link" href="{{ $service->publicUrl() }}" wire:navigate>{{ $service->name }}</a></h3>
                                @if ($rating && ! $rating->isUnrated() && $rating->average >= 4.5) <span class="topchoice">TOP RATED</span> @endif
                            </div>
                            <a class="cardshop" href="{{ route('customer.store', ['id' => $shop->id]) }}" wire:navigate>{{ $shop->store_name }}</a>
                            <div class="role">{{ $category->name }} &middot; {{ $shop->city }}</div>
                            <div class="stats">
                                @if ($rating && ! $rating->isUnrated())
                                    <span class="stars">&#9733; <b>{{ number_format($rating->average, 1) }}</b></span>
                                    <span><b>{{ $rating->count }}</b> {{ \Illuminate\Support\Str::plural('review', $rating->count) }}</span>
                                @else
                                    <span>New provider</span>
                                @endif
                                @if ($distance) <span><b>{{ $distance }}</b></span> @endif
                            </div>
                            <x-shop.directions class="provider-directions" :url="$shop->directionsUrl()" :name="$shop->store_name" />
                        </div>
                        <div class="pricebox">
                            <div class="cardicons">
                                @include('customer::engagement.card-heart', ['itemId' => $service->id, 'heartClass' => 'card-icon'])
                                @include('customer::engagement.share-button', [
                                    'name' => $service->name,
                                    'url' => $service->publicUrl(),
                                    'shareClass' => 'card-share card-icon',
                                ])
                            </div>
                            @include('customer::service.card-offer', ['note' => 'Pay after service'])
                        </div>
                    </article>
                @empty
                    <div class="empty">
                        <b>No services found</b>
                        {{ $locationLabel ? 'No provider in '.$category->name.' serves '.$locationLabel.' yet.' : 'Try another filter.' }}
                    </div>
                @endforelse
            </div>

            @include('customer::service.pager', ['paginator' => $services, 'noun' => 'service'])
        </section>

        <aside class="side">
            <div class="card">
                <h3>How booking works</h3>
                <p class="sub">Four short steps</p>
                <div class="sumrow"><span>1. Choose a service</span><b>Now</b></div>
                <div class="sumrow"><span>2. Pick a package and place</span><b>Next</b></div>
                <div class="sumrow"><span>3. Choose a date and time</span><b>&nbsp;</b></div>
                <div class="sumrow"><span>4. Review and send</span><b>&nbsp;</b></div>
                <div class="hint">Pay online when you book, or pay the provider after the service.</div>
            </div>
            <div class="card">
                <h3>Every provider is checked</h3>
                <p class="sub">Your peace of mind matters.</p>
                <div class="sumrow"><span>&check; Business documents</span><b>Checked</b></div>
                <div class="sumrow"><span>&check; Store approval</span><b>Approved</b></div>
                <div class="sumrow"><span>&check; Customer reviews</span><b>Shown</b></div>
            </div>
            @if (Route::has('customer.account.help'))
                <div class="card"><p class="support" style="margin:0">Not sure who to choose?
                    <a href="{{ route('customer.account.help') }}" wire:navigate><b>Talk to our support team &#8599;</b></a></p></div>
            @endif
        </aside>
    </div>
</main>

@push('styles')
    <style>
        #providerSelection .empty{padding:40px;text-align:center;border:1px dashed var(--line);border-radius:17px;background:#fff;color:var(--muted);font-size:13px}
        #providerSelection .empty b{display:block;color:var(--navy);margin-bottom:6px}
        @include('customer::service.css.provider-selection')
        @include('customer::shell.card-link-css')
        @include('customer::service.service-card-css')
        @include('customer::service.pager-css', ['scope' => '#providerSelection'])
    </style>
@endpush

@include('customer::shell.notify-script')
