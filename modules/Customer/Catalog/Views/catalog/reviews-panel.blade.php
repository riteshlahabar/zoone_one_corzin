{{--
    The Reviews tab of a product or a service: its own average, its store's,
    and its published reviews. Page CSS: catalog.reviews-styles.
    Expects: $itemRating, $storeRating, $reviews, $reviewsMax, $seller, $noun, $name, $verified, $after
--}}
<div class="rv-summary">
    <div>
        <b class="rv-big">{{ $itemRating->isUnrated() ? '—' : $itemRating->stars() }}</b>
        <span class="rv-stars" aria-hidden="true">{{ str_repeat('★', $itemRating->filledStars()) }}{{ str_repeat('☆', 5 - $itemRating->filledStars()) }}</span>
        <small>{{ $itemRating->isUnrated() ? 'No reviews for this '.$noun.' yet' : 'This '.$noun.' · '.$itemRating->label() }}</small>
    </div>
    <div>
        <b class="rv-big">{{ $storeRating->isUnrated() ? '—' : $storeRating->stars() }}</b>
        <span class="rv-stars" aria-hidden="true">{{ str_repeat('★', $storeRating->filledStars()) }}{{ str_repeat('☆', 5 - $storeRating->filledStars()) }}</span>
        <small>{{ $seller->store_name }} overall · {{ $storeRating->label() }}</small>
    </div>
</div>

@forelse ($reviews as $review)
    <article class="rv-item" wire:key="item-review-{{ $review->id }}">
        <div class="rv-head">
            <strong>{{ \Illuminate\Support\Str::of((string) $review->customer?->name)->before(' ')->whenEmpty(fn () => 'Customer') }}</strong>
            <span class="rv-stars" aria-label="{{ $review->rating }} out of 5">{{ str_repeat('★', (int) $review->rating) }}{{ str_repeat('☆', 5 - (int) $review->rating) }}</span>
        </div>
        <small class="rv-date">{{ $verified }} · {{ \App\Support\IstDate::date($review->created_at) }}</small>
        <p>{{ $review->body }}</p>
    </article>
@empty
    <p>Be the first to review {{ $name }} after {{ $after }}.</p>
@endforelse

@if ($reviews->count() < $itemRating->count && $reviews->count() < $reviewsMax)
    <button type="button" class="btn light rv-more" wire:click="showMoreReviews" wire:loading.attr="disabled">Show more reviews</button>
@endif
