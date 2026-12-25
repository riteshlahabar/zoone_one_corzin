{{-- Nested in #myBookings, whose page CSS draws the cards. Expects: $rows --}}
@php
    use App\Support\IstDate;
    use Illuminate\Support\Str;
@endphp
<div>
    @if ($rows->total() > 0)
        <section class="panel" style="margin-bottom:18px" data-lodging-bookings>
            <h2 style="font-size:17px;color:var(--navy);margin:0 0 14px">Room bookings</h2>
            @foreach ($rows as $booking)
                <article class="booking" wire:key="lodging-booking-{{ $booking->id }}">
                    <div class="btop"><div class="id">BOOKING ID: <b>{{ $booking->reference }}</b></div>
                        <span class="status tone-{{ $booking->current_status->tone() }}">{{ mb_strtoupper($booking->current_status->label()) }}</span></div>
                    <div class="bbody" style="grid-template-columns:minmax(0,1fr) auto">
                        <div class="details">
                            <h3>{{ $booking->seller->store_name }}</h3>
                            <div class="provider">{{ $booking->room_type_name }} &middot; {{ $booking->rooms->count() }} {{ Str::plural('room', $booking->rooms->count()) }} &middot; {{ $booking->guests }} {{ Str::plural('guest', $booking->guests) }}</div>
                            <div class="meta">
                                <span>&#9635; &nbsp; {{ IstDate::date($booking->check_in) }} to {{ IstDate::date($booking->check_out) }}</span>
                                <span>{{ $booking->nights }} {{ Str::plural('night', $booking->nights) }}</span>
                            </div>
                        </div>
                        <div class="price" style="grid-column:auto;text-align:right">{{ \App\Lodging\LodgingBill::of($booking)->total()->format() }}</div>
                    </div>
                    <div class="bfoot">
                        <span class="hint">{{ $booking->current_status->hintFor($booking->rooms->count()) }}</span>
                        <div class="buttons">
                            <a class="btn" href="{{ route('customer.lodging.show', ['id' => $booking->id]) }}" wire:navigate>View details</a>
                        </div>
                    </div>
                </article>
            @endforeach
            @if ($rows->hasPages())
                <nav class="pager" aria-label="Room booking pages">
                    <button type="button" class="pagebtn" wire:click="previousPage('stays')" @disabled($rows->onFirstPage())>&larr; Previous</button>
                    <span class="pagecount">Page {{ $rows->currentPage() }} of {{ $rows->lastPage() }}</span>
                    <button type="button" class="pagebtn" wire:click="nextPage('stays')" @disabled(! $rows->hasMorePages())>Next &rarr;</button>
                </nav>
            @endif
        </section>
    @endif
</div>
