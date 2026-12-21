{{-- Included once by the layout: the review popup, for a signed-in customer, away from buying, paying and signing in. --}}
@customer
    @unless (request()->routeIs(...\Modules\Customer\Engagement\Support\ReviewPromptGate::QUIET_ROUTES))
        @livewire('customer.engagement.review-popup')
    @endunless
@endcustomer
