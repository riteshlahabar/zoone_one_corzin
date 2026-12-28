{{--
    Account → Recently Viewed. Content from the <main> of
    `zoone_one_customer_recently_viewed.html`.
    Expects: $customer, $rows, $saved (item ids on the wishlist), $inCart,
    $bookable, $offSale, $total, $sorts
--}}
<main id="account-recently-viewed" class="accountpage">
    <div class="wrap">
        <div class="breadcrumb">
            <a href="{{ route('customer.home') }}">Home</a> &nbsp;/&nbsp;
            <a href="{{ route('customer.account.dashboard') }}">My Account</a> &nbsp;/&nbsp; <b>Recently Viewed</b>
        </div>

        <div class="accountlayout">
            @include('customer::account.sidebar', ['customer' => $customer])

            <div class="accountbody">
                <div class="pagehead">
                    <div>
                        <h1>Recently Viewed</h1>
                        <p>Pick up where you left off. Items you open while signed in are kept here.</p>
                    </div>
                    <span class="eg-count">{{ $total }} {{ $total === 1 ? 'ITEM' : 'ITEMS' }} VIEWED</span>
                </div>

                <div class="accounthero">
                    <div>
                        <div class="kicker">YOUR RECENT DISCOVERIES</div>
                        <h2>Still thinking it over?</h2>
                        <p>Compare your recent finds, save favourites or add them to your cart whenever you're ready.</p>
                    </div>
                </div>
                <div style="height:16px"></div>

                @include('customer::engagement.toolbar', [
                    'placeholder' => 'Search recently viewed items',
                    'sorts' => $sorts,
                ])

                @if ($total > 0)
                    <p style="text-align:right;margin:-6px 0 12px">
                        <button type="button" class="btn light" wire:click="clearHistory"
                            wire:confirm="Clear your whole viewing history?">Clear history</button>
                    </p>
                @endif

                @if ($rows->isEmpty())
                    <div class="eg-empty">
                        <h3>{{ $search !== '' ? 'Nothing matches that search' : 'Nothing viewed yet' }}</h3>
                        <p>Items you open while signed in will show up here.</p>
                    </div>
                @else
                    <div class="eg-grid">
                        @foreach ($rows as $row)
                            @php
                                $item = $row->item;
                                $reason = $offSale[$row->item_id];
                                $available = $reason === null;
                                $isSaved = in_array((int) $row->item_id, $saved, true);
                            @endphp
                            <article class="eg-card" wire:key="seen-{{ $row->id }}">
                                <div class="eg-photo">
                                    @include('customer::engagement.item-photo', ['item' => $item, 'url' => $available ? $item->publicUrl() : null])
                                    @if ($available)
                                        @include('customer::engagement.share-button', ['name' => $row->item_name, 'url' => $item->publicUrl()])
                                    @endif
                                    <span class="eg-tag">VIEWED {{ mb_strtoupper($row->viewed_at->diffForHumans()) }}</span>
                                    @if ($available || $isSaved)
                                        <button type="button" class="eg-heart"
                                            aria-label="{{ $isSaved ? 'Remove from wishlist' : 'Save to wishlist' }}"
                                            aria-pressed="{{ $isSaved ? 'true' : 'false' }}"
                                            wire:click="toggleSave({{ (int) $row->item_id }})">{!! $isSaved ? '&hearts;' : '&#9825;' !!}</button>
                                    @endif
                                </div>
                                <div class="eg-info">
                                    @include('customer::engagement.item-facts')
                                    @if ($available)
                                        <div class="eg-actions eg-buy">
                                            @include('customer::cart.item-buttons', ['look' => 'btn light'])
                                        </div>
                                    @endif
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
