{{-- Why a Cancel / Reschedule button is missing, when a provider rule closed it. Expects $cancelNotice, $rescheduleNotice. --}}
@foreach (array_filter([$rescheduleNotice, $cancelNotice]) as $notice)
    <div class="notice" role="status" data-change-notice>{{ $notice }}</div>
@endforeach
