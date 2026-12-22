{{--
    "Rate & Review" while something is left to rate, then a link to the reviews
    written. Nothing for an order that was not received.
    Expects: $checklist (ReviewChecklist), $class; optional $rateLabel
--}}
@if ($checklist->isOpen())
    <button type="button" class="{{ $class }}"
        wire:click="$dispatch('rate-purchase', { source: '{{ $checklist->source->value }}', id: {{ $checklist->id }} })">&#9733; {{ $rateLabel ?? 'Rate & Review' }}</button>
@elseif ($checklist->isComplete())
    <a class="{{ $class }}" href="{{ route('customer.account.reviews', [$checklist->source->value => $checklist->id]) }}">&check; Reviewed &middot; Edit</a>
@endif
