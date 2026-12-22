{{-- The on/off switch; it saves as soon as it is flipped. Expects $missing. --}}
<div class="card">
    <div class="card-body">
        <div class="form-check form-switch mb-1" data-crud-field="enabled">
            <input class="form-check-input" type="checkbox" role="switch" id="enabled" wire:model.live="enabled">
            <label class="form-check-label f-w-600" for="enabled">Take table bookings</label>
        </div>
        <p class="f-light mb-0">Booking a table is free for your customers. You accept or reject each booking. <a href="{{ route('seller.table-booking.tables') }}" wire:navigate>Manage your tables</a></p>
        @if ($enabled && $missing !== [])
            <div class="alert alert-light-warning mt-3 mb-0" role="status">
                <p class="mb-1 f-w-600">Customers cannot see “Book a Table” yet:</p>
                <ul class="mb-0">@foreach ($missing as $step)<li>{{ $step }}</li>@endforeach</ul>
            </div>
        @endif
    </div>
</div>
