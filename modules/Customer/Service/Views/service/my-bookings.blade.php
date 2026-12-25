{{--
    Account → My Bookings. Content from the <main> of
    `zoone_one_customer_my_bookings.html`; the account rail is the shared one.
    Expects: $customer, $rows, $counts, $gate
--}}
<main id="myBookings" class="accountpage">
    <div class="wrap">
        <div class="breadcrumb">
            <a href="{{ route('customer.home') }}" wire:navigate>Home</a> &nbsp;/&nbsp;
            @if (Route::has('customer.account.dashboard'))<a href="{{ route('customer.account.dashboard') }}" wire:navigate>My Account</a> &nbsp;/&nbsp;@endif
            <b>My Bookings</b>
        </div>

        <div class="accountlayout">
            @include('customer::account.sidebar', ['customer' => $customer])

            <div class="accountbody">
                <div class="intro">
                    <div><h1>My Bookings</h1><p>Manage your service appointments, track updates and view booking details.</p></div>
                    <span class="tag">&#9639; &nbsp; Service appointments</span>
                </div>

                <livewire:customer.table-booking.my-table-bookings />
                <livewire:customer.lodging.my-lodging-bookings />

                <section class="panel">
                    <div class="toolbar">
                        <div class="search"><label class="sr-only" for="bookingSearch">Search bookings</label>
                            <input id="bookingSearch" type="search" maxlength="80" wire:model.live.debounce.400ms="search" placeholder="Search by booking ID, service or provider..."></div>
                        <label class="sr-only" for="bookingSort">Sort bookings</label>
                        <select class="filter" id="bookingSort" wire:model.live="sort">
                            <option value="newest">Sort: Newest first</option>
                            <option value="oldest">Oldest first</option>
                        </select>
                    </div>

                    <div class="tabs">
                        @foreach (['all' => 'All bookings', 'upcoming' => 'Upcoming', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $key => $label)
                            <button type="button" class="tab {{ $tab === $key ? 'active' : '' }}" wire:click="setTab('{{ $key }}')">{{ $label }} <span>({{ $counts[$key] ?? 0 }})</span></button>
                        @endforeach
                    </div>

                    @forelse ($rows as $booking)
                        @php($start = $booking->starts_at->setTimezone(\App\Support\IstDate::TIMEZONE))
                        <article class="booking">
                            <div class="btop"><div class="id">BOOKING ID: <b>{{ $booking->reference }}</b></div>
                                <span class="status tone-{{ $booking->status->tone() }}">{{ mb_strtoupper($booking->statusLabel()) }}</span></div>
                            <div class="bbody">
                                <img class="serviceimg" loading="lazy" src="{{ \App\Support\ItemPhotoUrl::small($booking->service?->image_path) ?? asset('assets/customer/placeholder.svg') }}" alt="{{ $booking->service_name }}">
                                <div class="details">
                                    <h3>{{ $booking->service_name }}</h3>
                                    <div class="provider">{{ $booking->seller?->store_name }} &middot; {{ $booking->package_name }}</div>
                                    <div class="meta">
                                        <span>&#9635; &nbsp; {{ $start->format('D') }}, {{ \App\Support\IstDate::date($start) }}</span>
                                        <span>&#9711; &nbsp; {{ \App\Support\IstDate::time($start) }} &ndash; {{ \App\Support\IstDate::time($booking->ends_at) }}</span>
                                        <span>&#8982; &nbsp; {{ $booking->location->shortLabel() }}</span>
                                    </div>
                                </div>
                                <div class="price">{{ $booking->total_label }}<small>{{ $booking->paymentMethodLabel() }}</small></div>
                            </div>
                            <div class="bfoot">
                                <span class="hint">{{ $booking->hasPendingReschedule() ? 'Reschedule requested · waiting for the provider.' : $booking->customerHint() }}</span>
                                <div class="buttons">
                                    <a class="btn" href="{{ route('customer.booking', ['id' => $booking->id]) }}" wire:navigate>View details</a>
                                    @unless ($booking->status->isTerminal())
                                        <a class="btn primary" href="{{ route('customer.booking.tracking', ['id' => $booking->id]) }}" wire:navigate>Track booking</a>
                                    @endunless
                                    @include('customer::service.booking-review-link', ['class' => 'btn orange'])
                                    @if ($gate->reschedule($booking)->allowed)
                                        <a class="btn orange" href="{{ route('customer.booking.manage', ['id' => $booking->id]) }}?do=reschedule" wire:navigate>Reschedule</a>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="empty">
                            <h3>{{ $search !== '' ? 'No booking matches that search' : 'No service bookings yet' }}</h3>
                            <p>Book a local professional and your appointments will show here.</p>
                            <a class="btn primary" href="{{ route('customer.services') }}" wire:navigate>Browse services</a>
                        </div>
                    @endforelse

                    @include('customer::service.pager', ['paginator' => $rows, 'noun' => 'booking'])
                </section>
            </div>
        </div>
    </div>
</main>

@push('styles')
    <style>
        #myBookings .empty{text-align:center;padding:40px 10px;color:#737b94}
        #myBookings .empty h3{color:var(--navy);margin:0 0 6px}
        #myBookings .pager{display:flex;align-items:center;justify-content:space-between;gap:14px;margin-top:18px}
        #myBookings .pagebtn{padding:9px 14px;border:1px solid var(--line);border-radius:10px;background:#fff;color:var(--purple);font-size:12px;font-weight:800}
        #myBookings .pagecount{font-size:12px;color:var(--muted)}
        @include('customer::service.booking-shared-css', ['scope' => 'myBookings'])
        @include('customer::service.css.my-bookings')
    </style>
@endpush
