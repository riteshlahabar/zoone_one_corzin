{{-- Review and pay. Expects: $store, $settings, $chosen (PickedRooms), $coupon (?CouponQuote), $offers (the lodge's live coupons), $cancelNotice, $signedIn --}}
@php
    use App\Lodging\LodgingBill;
    use App\Support\IstDate;
    use Illuminate\Support\Str;
    $type = $chosen->found->type;
    $stay = $chosen->found->stay;
    $roomsTotal = $chosen->found->total();
    $total = ($coupon?->payable($roomsTotal) ?? $roomsTotal)->format();
@endphp
<div wire:key="review" x-data x-init="window.scrollTo(0, 0)">
    @include('customer::lodging.steps', ['at' => 2, 'last' => 'Lodge accepts', 'refused' => false])
    <h1>Review and pay</h1>
    <p class="lead">Check your stay, then pay to send it to {{ $store->store_name }}.</p>

    <form class="columns" wire:submit="pay" novalidate>
        <div>
            <section class="panel">
                <div class="phead"><h2>Your stay</h2><button type="button" class="change" wire:click="change">Change</button></div>
                <p class="chosen"><b>{{ $type->name }}</b><small>Up to {{ $type->max_guests }} {{ Str::plural('guest', $type->max_guests) }} per room</small></p>
                @include('customer::lodging.given-rooms', ['given' => $chosen->rooms->map(fn ($room): array => [$room->title(), $type->photosFor($room)])])
                <dl class="facts">
                    <div><dt>Check-in</dt><dd>{{ $stay->checkIn->format('l') }}, {{ IstDate::date($stay->checkIn) }}</dd></div>
                    <div><dt>Check-out</dt><dd>{{ $stay->checkOut->format('l') }}, {{ IstDate::date($stay->checkOut) }}</dd></div>
                    <div><dt>Nights</dt><dd>{{ $stay->nights() }}</dd></div>
                    <div><dt>Rooms</dt><dd>{{ $chosen->rooms->count() }}</dd></div>
                    <div><dt>Guests</dt><dd>{{ (int) $guests }}</dd></div>
                </dl>
                <ul class="tips">@include('customer::lodging.terms')</ul>
            </section>

            <section class="panel">
                <h2>Booked by</h2>
                @if ($signedIn)
                    <div class="pair">
                        <div @class(['field', 'is-invalid' => $errors->has('contactName')]) data-field="contactName">
                            <label for="contactName">Name <span class="req">*</span></label>
                            <input type="text" id="contactName" maxlength="80" autocomplete="name" wire:model="contactName"
                                @error('contactName') aria-invalid="true" aria-describedby="contactName-error" @enderror>
                            @error('contactName')<span class="field-error" id="contactName-error" role="alert">{{ $message }}</span>@enderror
                        </div>
                        <div @class(['field', 'is-invalid' => $errors->has('contactPhone')]) data-field="contactPhone">
                            <label for="contactPhone">Mobile number <span class="req">*</span></label>
                            <input type="tel" id="contactPhone" maxlength="10" inputmode="numeric" autocomplete="tel-national" wire:model="contactPhone"
                                @error('contactPhone') aria-invalid="true" aria-describedby="contactPhone-error" @enderror>
                            @error('contactPhone')<span class="field-error" id="contactPhone-error" role="alert">{{ $message }}</span>@enderror
                        </div>
                    </div>
                @else
                    <p class="small first">Please sign in to book. Your choices are kept.</p>
                @endif
            </section>

            <section class="panel">
                <h2>Payment method</h2>
                <p class="pay"><b>Pay online now</b><small>UPI, cards or net banking</small></p>
            </section>
        </div>

        <aside>
            <div class="panel">
                <h2>Price</h2>
                @include('customer::service.booking-coupon')
                {{-- Paying was refused because of the coupon above. --}}
                @if ($coupon !== null)
                    @error('couponCode')<div class="field" data-field="couponCode"><span class="field-error" role="alert">{{ $message }}</span></div>@enderror
                @endif
                <ul class="bill">
                    <li><span>{{ LodgingBill::sum($chosen->rooms->count(), $stay->nights(), $type->pricePerNight()) }}</span><span>{{ $roomsTotal->format() }}</span></li>
                    @if ($coupon?->applies() && ! $coupon->discount->isZero())
                        <li><span>Coupon {{ $coupon->coupon->code }}</span><span>&minus; {{ $coupon->discount->format() }}</span></li>
                    @endif
                </ul>
                <div class="total"><span>Total to pay</span><strong>{{ $total }}</strong></div>
                {{-- Next to the button, so it is read before paying. --}}
                <p class="notice">{{ $cancelNotice }}</p>
                <div class="field" data-field="payment">
                    @error('payment')<span class="field-error" role="alert">{{ $message }}</span>@enderror
                </div>
                <button type="submit" class="btn primary full" wire:loading.attr="disabled" wire:target="pay">
                    <span wire:loading.remove wire:target="confirmPayment">{{ $signedIn ? 'Pay '.$total : 'Sign in to pay' }}</span>
                    <span wire:loading wire:target="confirmPayment">Confirming your payment&hellip;</span>
                </button>
                <p class="small">If the lodge does not accept, or you cancel in time, the full amount is refunded.</p>
            </div>
        </aside>
    </form>
</div>
