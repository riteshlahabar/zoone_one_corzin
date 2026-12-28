{{--
    Account → My Wishlist. Content from the <main> of
    `zoone_one_customer_wishlist.html`; chrome and rail are the shell's.
    Expects: $customer, $rows, $total, $sorts
--}}
<main id="account-wishlist" class="accountpage">
    <div class="wrap">
        <div class="breadcrumb">
            <a href="{{ route('customer.home') }}">Home</a> &nbsp;/&nbsp;
            <a href="{{ route('customer.account.dashboard') }}">My Account</a> &nbsp;/&nbsp; <b>Wishlist</b>
        </div>

        <div class="accountlayout">
            @include('customer::account.sidebar', ['customer' => $customer])

            <div class="accountbody">
                <div class="pagehead">
                    <div>
                        <h1>My Wishlist</h1>
                        <p>Your saved picks, all in one place. Come back whenever you're ready.</p>
                    </div>
                    <div class="eg-headside">
                        <a class="btn light" href="{{ route('customer.account.favourite-stores') }}">Favourite stores &rarr;</a>
                        <span class="eg-count">{{ $total }} SAVED {{ $total === 1 ? 'ITEM' : 'ITEMS' }}</span>
                    </div>
                </div>

                @include('customer::engagement.toolbar', [
                    'placeholder' => 'Search your wishlist',
                    'sorts' => $sorts,
                ])

                @if ($rows->isEmpty())
                    <div class="eg-empty">
                        <h3>{{ $search !== '' ? 'Nothing matches that search' : 'Your wishlist is empty' }}</h3>
                        <p>Tap “Save to wishlist” on any item to keep it here.</p>
                        @if (Route::has('customer.categories'))
                            <a class="btn primary" href="{{ route('customer.categories') }}">Browse categories</a>
                        @endif
                    </div>
                @else
                    <div class="eg-grid">
                        @foreach ($rows as $row)
                            @php
                                $item = $row->item;
                                $available = $item?->isOnSale() && (bool) $item?->seller?->status?->canTrade();
                            @endphp
                            <article class="eg-card" wire:key="wish-{{ $row->id }}">
                                <div class="eg-photo">
                                    @include('customer::engagement.item-photo', ['item' => $item])
                                    @if ($available)
                                        @include('customer::engagement.share-button', ['name' => $row->item_name, 'url' => $item->publicUrl()])
                                    @endif
                                    @unless ($available)
                                        <span class="eg-tag">UNAVAILABLE</span>
                                    @endunless
                                    <button type="button" class="eg-heart" aria-label="Remove from wishlist"
                                        wire:click="remove({{ (int) $row->item_id }})">&hearts;</button>
                                </div>
                                <div class="eg-info">
                                    <div class="eg-vendor">{{ $item?->seller?->store_name ?? \App\Support\BusinessName::current().' store' }}</div>
                                    <h3>
                                        @if ($available)
                                            <a href="{{ route('customer.item', $row->item_id) }}">{{ $row->item_name }}</a>
                                        @else
                                            {{ $row->item_name }}
                                        @endif
                                    </h3>
                                    <div class="price">{{ \App\Support\Money::fromPaise((int) $row->item_price_paise)->format() }}</div>
                                    @unless ($available)
                                        <div class="eg-off">{{ $item?->offSaleReason() ?? 'Store not trading' }}</div>
                                    @endunless
                                    <div class="eg-actions">
                                        <button type="button" class="btn light"
                                            wire:click="remove({{ (int) $row->item_id }})">Remove</button>
                                        @if ($available)
                                            <a class="btn primary" href="{{ route('customer.item', $row->item_id) }}">View item</a>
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
