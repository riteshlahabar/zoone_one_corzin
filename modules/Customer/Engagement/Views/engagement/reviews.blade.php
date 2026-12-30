@php
    use App\Support\IstDate;
@endphp
{{--
    Account → Reviews & Ratings. Content from the <main> of
    `zoone_one_customer_reviews_ratings.html`.
    Expects: $customer, $rows, $pending, $pendingBookings, $pendingTables, $given (SellerRating), $submittedCount, $sorts
--}}
<main id="account-reviews" class="accountpage">
    <div class="wrap">
        <div class="breadcrumb">
            <a href="{{ route('customer.home') }}">Home</a> &nbsp;/&nbsp;
            <a href="{{ route('customer.account.dashboard') }}">My Account</a> &nbsp;/&nbsp; <b>Reviews &amp; Ratings</b>
        </div>

        <div class="accountlayout">
            @include('customer::account.sidebar', ['customer' => $customer])

            <div class="accountbody">
                <div class="pagehead">
                    <div>
                        <h1>Reviews &amp; Ratings</h1>
                        <p>Share your experience and see the feedback you have given to stores.</p>
                    </div>
                    <span class="eg-count">&#9733; YOUR FEEDBACK MATTERS</span>
                </div>

                <div class="rv-stats">
                    <div class="panel">
                        <small>Average rating given</small>
                        <strong>{{ $given->isUnrated() ? '—' : $given->stars() }}</strong>
                        <span class="rv-stars" aria-hidden="true">{{ str_repeat('★', $given->filledStars()) }}{{ str_repeat('☆', 5 - $given->filledStars()) }}</span>
                        <small>Based on {{ $submittedCount }} submitted {{ $submittedCount === 1 ? 'review' : 'reviews' }}</small>
                    </div>
                    <div class="panel">
                        <small>Reviews submitted</small>
                        <strong>{{ $submittedCount }}</strong>
                        <small>Across your orders and bookings</small>
                    </div>
                    <div class="panel">
                        <small>Pending reviews</small>
                        <strong>{{ $pending->total() + $pendingBookings->total() + $pendingTables->total() }}</strong>
                        <small>Items and services waiting for feedback</small>
                    </div>
                </div>

                @include('customer::engagement.pending-reviews')

                <div class="panel rv-block">
                    <div class="panelhead">
                        <div>
                            <h2>Your submitted reviews</h2>
                            <p class="sub">Reviews you have previously shared.</p>
                        </div>
                    </div>

                    @include('customer::engagement.toolbar', [
                        'placeholder' => 'Search your reviews',
                        'sorts' => $sorts,
                    ])

                    @if ($ofOrder !== '')
                        <p class="sub">Showing the reviews of one order. <button type="button" class="btn light" wire:click="$set('ofOrder', '')">Show all</button></p>
                    @endif

                    @forelse ($rows as $review)
                        <article class="rv-review" wire:key="review-{{ $review->id }}">
                            <div class="rv-reviewhead">
                                <div>
                                    <strong>{{ $review->item?->name ?? $review->shopName() }}</strong>
                                    <small>{{ $review->isOfShop() ? 'Shop review' : $review->seller?->store_name }} &middot; {{ IstDate::date($review->created_at) }}</small>
                                </div>
                                <span class="rv-stars" aria-label="{{ $review->rating }} out of 5">{{ str_repeat('★', (int) $review->rating) }}{{ str_repeat('☆', 5 - (int) $review->rating) }}</span>
                            </div>
                            @if (filled($review->body))
                                <p>{{ $review->body }}</p>
                            @endif
                            <div class="rv-reviewfoot">
                                {{-- A review of a petrol pump or a market yard trader came from no order or booking. --}}
                                @php($source = match (true) { $review->booking !== null => 'Booking '.$review->booking->reference, $review->tableBooking !== null => 'Table booking '.$review->tableBooking->reference, $review->order !== null => 'Order '.$review->order->order_number, default => null })
                                <small>{{ $source }}
                                    @if ($review->status !== \App\Enums\ReviewStatus::Published)
                                        {{ $source === null ? '' : '·' }} <b>{{ $review->status === \App\Enums\ReviewStatus::Pending ? 'Awaiting check — not public yet' : 'Not shown publicly' }}</b>
                                    @endif
                                </small>
                                <button type="button" class="btn light" wire:click="editReview({{ (int) $review->id }})">Edit review</button>
                            </div>
                        </article>
                    @empty
                        <p class="sub">{{ $search !== '' ? 'No review matches that search.' : 'No reviews yet.' }}</p>
                    @endforelse

                    @include('customer::engagement.pager', ['paginator' => $rows])
                </div>
            </div>
        </div>
    </div>

    @include('customer::engagement.review-modal')
</main>

@include('customer::engagement.styles')
@include('customer::engagement.reviews-styles')
