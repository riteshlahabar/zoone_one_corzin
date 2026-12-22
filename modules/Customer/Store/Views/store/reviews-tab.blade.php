{{--
    The Reviews tab of `/stores/{id}`: the shop's public rating, the shop
    reviews inside it, and their comments, a page at a time.
    Page CSS: catalog.reviews-styles.
    Expects: $store, $rating, $shopRating (SellerRating), $comments (paginator), $listingNoun
--}}
<div class="tabcontent">
    <div class="rv-summary">
        <div>
            <b class="rv-big">{{ $rating->isUnrated() ? '—' : $rating->stars() }}</b>
            <span class="rv-stars" aria-hidden="true">{{ str_repeat('★', $rating->filledStars()) }}{{ str_repeat('☆', 5 - $rating->filledStars()) }}</span>
            <small>{{ $rating->isUnrated() ? 'No reviews yet' : 'Overall, with '.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::plural($listingNoun)).' · '.$rating->label() }}</small>
        </div>
        <div>
            <b class="rv-big">{{ $shopRating->isUnrated() ? '—' : $shopRating->stars() }}</b>
            <span class="rv-stars" aria-hidden="true">{{ str_repeat('★', $shopRating->filledStars()) }}{{ str_repeat('☆', 5 - $shopRating->filledStars()) }}</span>
            <small>{{ $shopRating->isUnrated() ? 'The shop itself is not rated yet' : 'The shop itself · '.$shopRating->label() }}</small>
        </div>
    </div>

    @forelse ($comments as $review)
        <article class="rv-item" wire:key="shop-review-{{ $review->id }}">
            <div class="rv-head">
                <strong>{{ $review->reviewerName() }}</strong>
                <span class="rv-stars" role="img" aria-label="{{ $review->rating }} out of 5">{{ str_repeat('★', (int) $review->rating) }}{{ str_repeat('☆', 5 - (int) $review->rating) }}</span>
            </div>
            <small class="rv-date">{{ match (true) { $review->booking_id !== null => 'Verified booking', $review->table_booking_id !== null => 'Verified visit', default => 'Verified purchase' } }} · {{ \App\Support\IstDate::date($review->created_at) }}</small>
            <p>{{ $review->body }}</p>
        </article>
    @empty
        <p>No comments about {{ $store->store_name }} yet. Customers can write one after their order arrives.</p>
    @endforelse

    @include('customer::store.pager', ['paginator' => $comments, 'noun' => 'comment'])
</div>
