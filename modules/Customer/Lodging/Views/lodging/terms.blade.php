{{-- The lodge's own times, as a list item. Expects: $settings (LodgingSettings) --}}
<li>Check-in is from <b>{{ \App\Support\IstDate::time($settings->checkInTime) }}</b> and check-out is by <b>{{ \App\Support\IstDate::time($settings->checkOutTime) }}</b>.</li>
