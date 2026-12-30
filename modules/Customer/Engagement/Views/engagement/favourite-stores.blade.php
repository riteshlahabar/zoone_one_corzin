{{--
    Account → Favourite Stores. Content from the <main> of
    `zoone_one_customer_favourite_stores.html`. The card of a store that is trading
    opens its page wherever it is clicked (shell.card-link-css). A petrol pump or trader
    the admin added has a card of its own (favourite-place-card).
    Expects: $customer, $rows, $ratings (seller id => SellerRating), $total, $sorts
--}}
<main id="account-favourite-stores" class="accountpage">
    <div class="wrap">
        <div class="breadcrumb">
            <a href="{{ route('customer.home') }}">Home</a> &nbsp;/&nbsp;
            <a href="{{ route('customer.account.dashboard') }}">My Account</a> &nbsp;/&nbsp; <b>Favourite Stores</b>
        </div>

        <div class="accountlayout">
            @include('customer::account.sidebar', ['customer' => $customer])

            <div class="accountbody">
                <div class="pagehead">
                    <div>
                        <h1>Favourite Stores</h1>
                        <p>Keep your favourite local businesses close and discover what's new.</p>
                    </div>
                    <div class="eg-headside">
                        <a class="btn light" href="{{ route('customer.account.wishlist') }}">Wishlist &rarr;</a>
                        <span class="eg-count">{{ $total }} {{ $total === 1 ? 'FAVOURITE' : 'FAVOURITES' }}</span>
                    </div>
                </div>

                @include('customer::engagement.toolbar', [
                    'placeholder' => 'Search favourite stores',
                    'sorts' => $sorts,
                ])

                @if ($rows->isEmpty())
                    <div class="eg-empty">
                        <h3>{{ $search !== '' ? 'Nothing matches that search' : 'No favourite stores yet' }}</h3>
                        <p>Tap “Add to favourites” on a store's page to keep it here.</p>
                        @if (Route::has('customer.stores'))
                            <a class="btn primary" href="{{ route('customer.stores') }}">Browse stores</a>
                        @endif
                    </div>
                @else
                    <div class="eg-grid">
                        @foreach ($rows as $row)
                            @if ($row->place !== null)
                                @include('customer::engagement.favourite-place-card', ['row' => $row, 'place' => $row->place])
                                @continue
                            @endif
                            @php
                                $store = $row->seller;
                                $trading = (bool) $store?->status?->canTrade();
                                // The logo, else the store's own cover; both columns are already loaded.
                                $logo = $store?->smallLogoUrl();
                                $photo = $logo ?? \App\Support\StoreImagePath::smallUrl($store?->cover_path, (int) $row->seller_id);
                                $rating = $ratings[(int) $row->seller_id] ?? null;
                            @endphp
                            <article @class(['eg-card', 'card-opens' => $trading]) wire:key="fav-{{ $row->id }}">
                                <div class="eg-photo">
                                    @if ($photo !== null)
                                        <img src="{{ $photo }}" alt="{{ $row->store_name }}" loading="lazy" @if ($logo !== null) style="object-fit:contain" @endif>
                                    @else
                                        <span class="eg-mono" aria-hidden="true">{{ mb_strtoupper(mb_substr((string) $row->store_name, 0, 1)) }}</span>
                                    @endif
                                    @if ($trading)
                                        <span class="eg-tag">&#10003; VERIFIED STORE</span>
                                    @else
                                        <span class="eg-tag">NOT TRADING</span>
                                    @endif
                                    <button type="button" class="eg-heart" aria-label="Remove favourite"
                                        wire:click="remove({{ (int) $row->seller_id }})">&hearts;</button>
                                </div>
                                <div class="eg-info">
                                    <div class="eg-vendor">{{ $store?->category?->name ?? 'Store' }}</div>
                                    <h3>
                                        @if ($trading)
                                            <a class="card-link" href="{{ route('customer.store', $row->seller_id) }}">{{ $row->store_name }}</a>
                                        @else
                                            {{ $row->store_name }}
                                        @endif
                                    </h3>
                                    <div class="eg-meta">
                                        <span>&#9733; {{ $rating?->label() ?? 'New' }}</span>
                                        @if ($store?->city)
                                            <span>&#8982; {{ $store->city }}</span>
                                        @endif
                                        @if ($trading)
                                            <span>{{ $store->isOpenNow() ? 'Open now' : 'Closed now' }}</span>
                                        @endif
                                    </div>
                                    @if ($trading)
                                        <x-shop.directions class="eg-directions" :url="$store->directionsUrl()" :name="$row->store_name" />
                                    @endif
                                    <div class="eg-actions">
                                        <button type="button" class="btn light"
                                            wire:click="remove({{ (int) $row->seller_id }})">Remove</button>
                                        @if ($trading)
                                            <a class="btn primary" href="{{ route('customer.store', $row->seller_id) }}" tabindex="-1">Visit store</a>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    @include('customer::engagement.pager', ['paginator' => $rows])
                @endif
            </div>
        </div>
    </div>
</main>

@include('customer::engagement.styles')
@push('styles')
    <style>
        @include('customer::shell.card-link-css')
    </style>
@endpush
