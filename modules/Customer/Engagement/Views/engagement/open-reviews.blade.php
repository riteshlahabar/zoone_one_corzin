{{--
    The reviews of a petrol pump or a market yard trader. The same summary,
    rows, pager and form as the other review screens. State: OpenReviews.
    Page CSS: engagement.open-reviews-styles, included by the page.
    Expects: $shown (SellerRating), $comments (paginator), $mine (?Review)
--}}
<div class="openreviews">
    <div class="rv-panelhead">
        <h3>{{ $heading }}</h3>
        <button type="button" class="btn light" wire:click="startReview" wire:loading.attr="disabled">{{ $mine === null ? 'Write a review' : 'Edit your review' }}</button>
    </div>

    <div class="rv-summary">
        <div>
            <b class="rv-big">{{ $shown->isUnrated() ? '—' : $shown->stars() }}</b>
            <span class="rv-stars" aria-hidden="true">{{ str_repeat('★', $shown->filledStars()) }}{{ str_repeat('☆', 5 - $shown->filledStars()) }}</span>
            <small>{{ $shown->isUnrated() ? 'No reviews yet' : $shown->label() }}</small>
        </div>
    </div>

    @forelse ($comments as $review)
        <article class="rv-item" wire:key="open-review-{{ $review->id }}">
            <div class="rv-head">
                <strong>{{ $review->reviewerName() }}</strong>
                <span class="rv-stars" role="img" aria-label="{{ $review->rating }} out of 5">{{ str_repeat('★', (int) $review->rating) }}{{ str_repeat('☆', 5 - (int) $review->rating) }}</span>
            </div>
            <small class="rv-date">{{ \App\Support\IstDate::date($review->created_at) }}</small>
            <p>{{ $review->body }}</p>
        </article>
    @empty
        <p>No comments about {{ $reviewSubject }} yet.</p>
    @endforelse

    @include('customer::store.pager', ['paginator' => $comments, 'noun' => 'comment'])

    @include('customer::engagement.review-modal')
</div>
