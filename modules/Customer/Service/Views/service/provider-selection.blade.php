{{--
    `/services/category/{category}` — content is the <main> of
    `zoone_one_provider_selection.html`, scoped to #providerSelection. The
    design's experience years and skill tags are replaced by facts the
    domain holds: the provider's bookable services in this category, each
    with its own buttons. The name's link covers the card and opens the shop's page.
--}}
<main id="providerSelection" class="wrap">
    <div class="breadcrumb">
        <a href="{{ route('customer.home') }}" wire:navigate>Home</a> &nbsp; / &nbsp;
        <a href="{{ route('customer.services') }}" wire:navigate>Services</a> &nbsp; / &nbsp;
        {{ $category->name }} &nbsp; / &nbsp; <b>Choose provider</b>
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
                    <h2>Available professionals{{ $locationLabel ? ' near you' : '' }}</h2>
                    <p>{{ $locationLabel ? $locationLabel.' · ' : '' }}{{ $providers->total() }} {{ \Illuminate\Support\Str::plural('provider', $providers->total()) }} found
                        @if ($locationLabel && $providers->total() > 0) <span style="color:#16865b;font-weight:800">&#9679; Available for your area</span> @endif
                    </p>
                </div>
                <div data-field="sort">
                    <label class="sr-only" for="providerSort">Sort providers</label>
                    <select class="sort" id="providerSort" wire:model.live="sort">
                        <option value="recommended">Sort: Recommended</option>
                        <option value="rating">Highest rated</option>
                        <option value="price_asc">Price: Low to high</option>
                    </select>
                </div>
            </div>

            <div class="filters">
                <span class="filter-label">FILTER BY</span>
                @foreach (['all' => 'All providers', 'top' => 'Top rated', 'today' => 'Available today', 'budget' => 'Budget friendly'] as $key => $label)
                    <button type="button" class="chip {{ $chip === $key ? 'active' : '' }}" wire:click="setChip('{{ $key }}')">{{ $label }}</button>
                @endforeach
            </div>

            <div id="providers">
                @forelse ($providers as $provider)
                    @php
                        $list = $servicesBySeller[(int) $provider->id] ?? [];
                        $rating = $facts['ratings'][(int) $provider->id] ?? null;
                        $distance = $facts['distances'][(int) $provider->id] ?? null;
                        $cover = collect($list)->lazy()->map(fn ($service) => \App\Support\ItemPhotoUrl::small($service->image_path))->filter()->first();
                    @endphp
                    <article class="provider card-opens" wire:key="provider-{{ $provider->id }}">
                        <div class="photo">
                            <img src="{{ $cover ?? asset('assets/customer/placeholder.svg') }}" alt="{{ $provider->store_name }}" loading="lazy">
                            <span class="verified">&check; VERIFIED</span>
                        </div>
                        <div>
                            <div class="pname"><h3><a class="card-link" href="{{ route('customer.store', ['id' => $provider->id]) }}" wire:navigate>{{ $provider->store_name }}</a></h3>
                                @if ($rating && ! $rating->isUnrated() && $rating->average >= 4.5) <span class="topchoice">TOP RATED</span> @endif
                            </div>
                            <div class="role">{{ $category->name }} &middot; {{ $provider->city }}</div>
                            <div class="stats">
                                @if ($rating && ! $rating->isUnrated())
                                    <span class="stars">&#9733; <b>{{ number_format($rating->average, 1) }}</b></span>
                                    <span><b>{{ $rating->count }}</b> {{ \Illuminate\Support\Str::plural('review', $rating->count) }}</span>
                                @else
                                    <span>New provider</span>
                                @endif
                                @if ($distance) <span><b>{{ $distance }}</b></span> @endif
                            </div>
                            <x-shop.directions class="provider-directions" :url="$provider->directionsUrl()" :name="$provider->store_name" />
                        </div>
                        <div class="pricebox">
                            <small>Starting from</small>
                            <strong>{{ (int) $provider->from_price_paise > 0 ? \App\Support\Money::fromPaise((int) $provider->from_price_paise)->format() : 'On quotation' }}</strong>
                            <em>Pay after service</em>
                            @if ($list !== [])
                                <a class="selectbtn" href="{{ route('customer.book', ['id' => $list[0]->id]) }}" wire:navigate>Select provider</a>
                            @endif
                        </div>
                        @includeWhen($list !== [], 'customer::service.service-rows', ['services' => $list])
                    </article>
                @empty
                    <div class="empty">
                        <b>No providers found</b>
                        {{ $locationLabel ? 'No provider in '.$category->name.' serves '.$locationLabel.' yet.' : 'Try another filter.' }}
                    </div>
                @endforelse
            </div>

            @include('customer::service.pager', ['paginator' => $providers, 'noun' => 'provider'])
        </section>

        <aside class="side">
            <div class="card">
                <h3>How booking works</h3>
                <p class="sub">Four short steps</p>
                <div class="sumrow"><span>1. Choose a provider</span><b>Now</b></div>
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
        #providerSelection a.selectbtn{text-align:center}
        #providerSelection .empty{padding:40px;text-align:center;border:1px dashed var(--line);border-radius:17px;background:#fff;color:var(--muted);font-size:13px}
        #providerSelection .empty b{display:block;color:var(--navy);margin-bottom:6px}
        @include('customer::service.css.provider-selection')
        @include('customer::shell.card-link-css')
        @include('customer::service.service-rows-css')
    </style>
@endpush

@include('customer::shell.notify-script')
