{{-- The signed-in customer's latest enquiry to this store and its reply, as a
     service page shows it. Its styles come with customer::enquiry.window.
     Expects: $myEnquiry (?Enquiry, with traderProduct) --}}
@if ($myEnquiry !== null)
    <div class="enq-mine">
        <b>You asked:</b> {{ \Illuminate\Support\Str::limit($myEnquiry->summary(), 160) }}<br>
        @if ($myEnquiry->isAnswered())
            <b class="replied">Reply:</b> <span>{{ $myEnquiry->reply }}</span>
        @else
            Waiting for the reply.
        @endif
    </div>
@endif
