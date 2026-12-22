{{-- A restaurant table booking on the pay page. Expects: $table, $total --}}
@php use App\Support\IstDate; @endphp
<div class="sumline"><span>{{ IstDate::date($table->starts_at) }}, {{ IstDate::time($table->starts_at) }} · {{ $table->guests }} {{ Str::plural('guest', $table->guests) }}</span><strong>{{ $table->table_name }}</strong></div>
@if ($table->with_food)
    @foreach ($table->dishes as $dish)
        <div class="sumline" data-pay-dish><span>{{ $dish->name }} × {{ $dish->quantity }}</span><strong>{{ $dish->lineTotal()->format() }}</strong></div>
    @endforeach
    <div class="sumline"><span>Table charge</span><strong>None with food</strong></div>
@else
    <div class="sumline"><span>Table only – booking charge</span><strong>{{ $total->format() }}</strong></div>
@endif
<div class="sumline"><span>Status</span><strong>{{ $table->statusLabel() }}</strong></div>
