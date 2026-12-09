@php
    use App\Support\IstDate;
@endphp
{{--
    Account → Reviews & Ratings. Content from the <main> of
    `zoone_one_customer_reviews_ratings.html`.
    Expects: $customer, $rows, $pending, $given (SellerRating), $submittedCount, $sorts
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
                        <small>Across your delivered orders</small>
                    </div>
                    <div class="panel">
                        <small>Pending reviews</small>
                        <strong>{{ $pending->total() }}</strong>
                        <small>Delivered items waiting for feedback</small>
                    </div>
                </div>

                <div class="panel rv-block">
                    <div class="panelhead">
                        <div>
                            <h2>Pending reviews</h2>
                            <p class="sub">Your delivered orders waiting for feedback.</p>
                        </div>
                        <span class="pill">{{ $pending->total() }} to review</span>
                    </div>

                    @forelse ($pending as $line)
                        <div class="rv-row" wire:key="pending-{{ $line->id }}">
                            <div>
                                <strong>{{ $line->item_name }} &middot; {{ $line->order?->seller?->store_name }}</strong>
                                <small>Order {{ $line->order?->order_number }}
                                    @if ($line->order?->delivered_at)
                                        &middot; Delivered {{ IstDate::date($line->order->delivered_at) }}
                                    @endif
                                </small>
                            </div>
                            <button type="button" class="btn primary"
                                wire:click="startReview({{ (int) $line->order_id }}, {{ (int) $line->item_id }}, @js((string) $line->item_name))">Write a review</button>
                        </div>
                    @empty
                        <p class="sub">Nothing waiting. Delivered orders show up here so you can review them.</p>
                    @endforelse

                    @include('customer::engagement.pager', ['paginator' => $pending, 'pageName' => 'pending'])
                </div>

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

                    @forelse ($rows as $review)
                        <article class="rv-review" wire:key="review-{{ $review->id }}">
                            <div class="rv-reviewhead">
                                <div>
                                    <strong>{{ $review->item?->name ?? $review->seller?->store_name }}</strong>
                                    <small>{{ $review->seller?->store_name }} &middot; {{ IstDate::date($review->created_at) }}</small>
                                </div>
                                <span class="rv-stars" aria-label="{{ $review->rating }} out of 5">{{ str_repeat('★', (int) $review->rating) }}{{ str_repeat('☆', 5 - (int) $review->rating) }}</span>
                            </div>
                            <p>{{ $review->body }}</p>
                            <div class="rv-reviewfoot">
                                <small>Order {{ $review->order?->order_number ?? '—' }}
                                    @if ($review->status !== \App\Enums\ReviewStatus::Published)
                                        &middot; <b>{{ $review->status === \App\Enums\ReviewStatus::Pending ? 'Awaiting check — not public yet' : 'Not shown publicly' }}</b>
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
