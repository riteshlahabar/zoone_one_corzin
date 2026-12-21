{{-- "Rate & Review" for a completed booking, or a link to what was written. Expects: $booking, $class --}}
@include('customer::engagement.rate-button', ['checklist' => \App\Support\Review\ReviewChecklist::of($booking), 'class' => $class])
