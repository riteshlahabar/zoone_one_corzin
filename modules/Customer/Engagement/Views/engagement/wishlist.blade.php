{{--
    Account → My Wishlist. Content from the <main> of
    `zoone_one_customer_wishlist.html`; chrome and rail are the shell's.
    Expects: $customer, $rows, $inCart, $bookable, $offSale, $total, $sorts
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
                                $reason = $offSale[$row->item_id];
                                $available = $reason === null;
                            @endphp
                            <article class="eg-card" wire:key="wish-{{ $row->id }}">
                                <div class="eg-photo">
                                    @include('customer::engagement.item-photo', ['item' => $item, 'url' => $available ? $item->publicUrl() : null])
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
                                    @include('customer::engagement.item-facts')
                                    <div class="eg-actions eg-buy">
                                        @includeWhen($available, 'customer::cart.item-buttons', ['look' => 'btn light'])
                                        <button type="button" class="btn light"
                                            wire:click="remove({{ (int) $row->item_id }})">Remove</button>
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
@include('customer::shell.notify-script')
