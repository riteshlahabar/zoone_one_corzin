{{-- Opens the review form for a completed booking, or the review already written. Expects: $booking, $class --}}
@if ($booking->awaitsReview() || $booking->review)
    <a class="{{ $class }}" href="{{ route('customer.account.reviews', ['booking' => $booking->id]) }}" wire:navigate>{{ $booking->review ? 'Edit your review' : 'Write a review' }}</a>
@endif
