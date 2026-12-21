@php
    use App\Support\IstDate;
@endphp
<div class="card sd-section h-100">
    <div class="card-header pb-0">
        <h5 class="mb-0"><i class="fa-solid fa-calendar-check me-2 font-primary" aria-hidden="true"></i>Recent bookings</h5>
        <a href="{{ route('seller.booking.index', ['f' => ['stage' => 'all']]) }}" class="f-12 f-w-600" wire:navigate>
            All bookings <i class="fa-solid fa-arrow-right ms-1" aria-hidden="true"></i>
        </a>
    </div>
    <div class="card-body">
        @if ($recentBookings->isEmpty())
            <div class="panel-empty">No bookings yet. New bookings appear here as soon as they are placed.</div>
        @else
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Booking</th>
                            <th scope="col">Customer</th>
                            <th scope="col">Service</th>
                            <th scope="col">Appointment</th>
                            <th scope="col" class="text-end">Total</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentBookings as $booking)
                            <tr wire:key="recent-{{ $booking->id }}">
                                <td>
                                    <a href="{{ route('seller.booking.show', $booking->id) }}" class="f-w-600" wire:navigate>
                                        {{ $booking->reference }}
                                    </a>
                                </td>
                                <td>{{ $booking->customer?->name ?? '—' }}</td>
                                <td>{{ $booking->service_name }}</td>
                                <td class="f-light">{{ IstDate::dateTime($booking->starts_at) }}</td>
                                <td class="text-end f-w-600">{{ $booking->total_label }}</td>
                                <td>
                                    <span class="badge badge-light-{{ $booking->status->colour() }}">
                                        {{ $booking->statusLabel() }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
