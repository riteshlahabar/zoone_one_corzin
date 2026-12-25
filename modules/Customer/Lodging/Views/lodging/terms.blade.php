{{-- The lodge's own times and cancel rule, as list items. Expects: $settings (LodgingSettings) --}}
@php($hours = $settings->cancelWindowHours)
<li>Check-in is from <b>{{ \App\Support\IstDate::time($settings->checkInTime) }}</b> and check-out is by <b>{{ \App\Support\IstDate::time($settings->checkOutTime) }}</b>.</li>
<li>Once the lodge accepts, you can cancel until <b>{{ $hours === 0 ? 'check-in' : $hours.' '.\Illuminate\Support\Str::plural('hour', $hours).' before check-in' }}</b> and get a full refund.</li>
