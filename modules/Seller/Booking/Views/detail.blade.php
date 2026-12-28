@php
    use App\Enums\BookingStatus;
    use App\Support\IstDate;
    $labels = [
        BookingStatus::Confirmed->value => 'Accept booking',
        BookingStatus::Declined->value => 'Decline',
        BookingStatus::InProgress->value => 'Start the job',
        BookingStatus::Completed->value => 'Mark completed',
    ];
    $tooEarly = $booking->isBeforeServiceDay();
@endphp
<div class="container-fluid">
    @include('cuba.layouts.flash')
    <div class="row">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header pb-0 d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <div>
                        <h4 class="mb-1">{{ $booking->reference }}</h4>
                        <p class="f-light mb-0">{{ $booking->customer?->name }} · {{ $booking->contact_phone ?: 'no phone' }} · booked {{ IstDate::dateTime($booking->created_at) }}</p>
                    </div>
                    <span class="badge badge-light-{{ $booking->status->colour() }} f-14">{{ $booking->statusLabel() }}</span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordernone">
                            <tbody>
                                @if ($booking->hasSeveralServices())
                                    <tr data-services><th scope="row" class="f-light">Services ({{ $booking->services->count() }})</th><td>
                                        @foreach ($booking->services as $line)
                                            <div>{{ $loop->iteration }}. {{ $line->service_name }} · {{ $line->package_name }} <span class="f-light">({{ $line->duration()->label() }})</span></div>
                                        @endforeach
                                    </td></tr>
                                @else
                                    <tr><th scope="row" class="f-light">Service</th><td>{{ $booking->service_name }} · {{ $booking->package_name }}</td></tr>
                                @endif
                                <tr><th scope="row" class="f-light">When</th><td>{{ IstDate::dateTime($booking->starts_at) }} – {{ IstDate::time($booking->ends_at) }} ({{ $booking->duration()->label() }})</td></tr>
                                <tr><th scope="row" class="f-light">Where</th><td>{{ $booking->location->label() }}@if ($booking->address_text)<br>{{ $booking->address_text }}@endif</td></tr>
                                @foreach ($booking->answerList() as $row)
                                    <tr><th scope="row" class="f-light">{{ $row['label'] }}</th><td>{{ $row['answer'] }}</td></tr>
                                @endforeach
                                @if ($booking->notes)<tr><th scope="row" class="f-light">Customer notes</th><td style="white-space:pre-line">{{ $booking->notes }}</td></tr>@endif
                                @if ($booking->status_reason)<tr><th scope="row" class="f-light">{{ $booking->statusReasonLabel() }}</th><td>{{ $booking->status_reason }}</td></tr>@endif
                            </tbody>
                            <tfoot>
                                @foreach ($booking->services as $line)
                                    <tr><td class="text-end f-light">{{ $line->service_name }} · {{ $line->package_name }}</td><td class="text-end">{{ $line->price()->format() }}</td></tr>
                                @endforeach
                                @unless ($booking->hasSeveralServices())
                                    <tr><td class="text-end f-light">Package</td><td class="text-end">{{ $booking->price_label }}</td></tr>
                                @endunless
                                <tr><td class="text-end f-light">Visit fee{{ $booking->hasSeveralServices() ? ' (charged once)' : '' }}</td><td class="text-end">{{ $booking->visitFee()->format() }}</td></tr>
                                @unless ($booking->discount()->isZero())
                                    <tr><td class="text-end f-light">Your coupon {{ $booking->coupon_code }}</td><td class="text-end">&minus; {{ $booking->discount()->format() }}</td></tr>
                                @endunless
                                <tr><td class="text-end f-w-600">{{ $payment->isDueAfterService() ? 'Collect after service' : 'Total' }}</td><td class="text-end f-w-600">{{ $booking->total_label }}</td></tr>
                                @unless ($payment->isDueAfterService())
                                    <tr><td colspan="2" class="text-end f-light" data-payment-position>{{ $payment->isStopped() ? $payment->afterCancellingForStaff() : $booking->paymentMethodLabel().': '.mb_strtolower($payment->label()) }}</td></tr>
                                @endunless
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header pb-0"><h5 class="mb-0">Activity</h5></div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        @foreach ($booking->events->sortBy('id') as $event)
                            <li class="mb-2"><span class="f-w-600">{{ $event->kind->title() }}</span>
                                <span class="f-light f-12">· {{ $event->doneByFor(\App\Enums\BookingActor::Provider) ?? 'automatic' }} · {{ IstDate::dateTime($event->created_at) }}</span>
                                @if ($event->note)<div class="f-12">{{ $event->note }}</div>@endif</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            @if (in_array($booking->status, [BookingStatus::AwaitingProvider, BookingStatus::AwaitingCustomer], true))
                @php($priceFixed = $payment->priceIsFixed())
                @php($quote = ! $priceFixed && (bool) $booking->service?->isQuotationOnly())
                <div class="card border-primary">
                    <div class="card-header pb-0">
                        <h5 class="mb-0">{{ $quote ? 'Send a quotation' : 'Propose a change' }}</h5>
                        <p class="f-light mb-0">
                            {{ $quote ? 'This service is priced by quotation. The booking is confirmed when the customer accepts your price.'
                                : 'Offer another time'.($priceFixed ? '' : ', a revised price or both').'. The customer accepts or declines.' }}
                        </p>
                    </div>
                    <div class="card-body">
                        @if ($booking->status === BookingStatus::AwaitingCustomer)
                            <div class="alert alert-light-warning py-2">
                                Waiting for the customer:
                                {{ collect([$booking->proposed_starts_at ? IstDate::dateTime($booking->proposed_starts_at) : null, $priceFixed ? null : $booking->proposedPrice()?->format()])->filter()->implode(' · ') ?: 'no change to the time' }}.
                                @if ($priceFixed && $booking->proposedPrice()) Your earlier price no longer applies: they can accept at the price already paid. @endif
                                You can send a revised proposal below.
                            </div>
                        @endif
                        @include('seller-booking::proposed-time')
                        <div class="mb-2" data-crud-field="proposedPrice">
                            @if ($priceFixed)
                                <p class="f-light f-12 mb-0" data-price-fixed>{{ \App\Booking\BookingPaymentPosition::PRICE_FIXED }}</p>
                            @else
                                <label class="form-label" for="proposedPrice">{{ $quote ? 'Quoted price (₹)' : ($booking->hasSeveralServices() ? 'Revised price for all the services (₹, optional)' : 'Revised price (₹, optional)') }}@if ($quote) <span class="text-danger" aria-hidden="true">*</span>@endif</label>
                                <input id="proposedPrice" type="number" min="1" step="0.01" class="form-control @error('proposedPrice') is-invalid @enderror" wire:model="proposedPrice">
                                @error('proposedPrice')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            @endif
                        </div>
                        <div class="mb-3" data-crud-field="proposalNote">
                            <label class="form-label" for="proposalNote">Note to the customer</label>
                            <input id="proposalNote" class="form-control @error('proposalNote') is-invalid @enderror" maxlength="500" wire:model="proposalNote">
                            @error('proposalNote')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <button type="button" class="btn btn-primary" wire:click="propose" wire:loading.attr="disabled">
                            {{ $quote ? 'Send quotation' : 'Send proposal' }}
                        </button>
                    </div>
                </div>
            @endif

            @if ($booking->hasPendingReschedule())
                <div class="card border-warning">
                    <div class="card-header pb-0"><h5 class="mb-0">Reschedule request</h5>
                        <p class="f-light mb-0">The customer asks for {{ IstDate::dateTime($booking->reschedule_starts_at) }}.</p></div>
                    <div class="card-body">
                        <p class="mb-2">{{ $booking->reschedule_reason }}@if ($booking->reschedule_note) — {{ $booking->reschedule_note }}@endif</p>
                        <p class="mb-2 f-w-600 {{ $askedTimeIsFree ? 'txt-success' : 'txt-danger' }}" data-asked-time>
                            {{ $askedTimeIsFree ? 'This time is still free.' : ($askedTimeBreak ?? 'This time is no longer free.').' Keep the original, so the customer can ask for another.' }}
                        </p>
                        <label class="form-label" for="rescheduleNote">Note to the customer (if declining)</label>
                        <input id="rescheduleNote" class="form-control mb-3" maxlength="300" wire:model="rescheduleNote">
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-primary" wire:click="approveReschedule" wire:loading.attr="disabled" @disabled(! $askedTimeIsFree)>Approve new time</button>
                            <button type="button" class="btn btn-outline-danger" wire:click="declineReschedule" wire:loading.attr="disabled">Keep original</button>
                        </div>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-header pb-0"><h5 class="mb-0">Next step</h5>
                    <p class="f-light mb-0">{{ $moves === [] ? 'Nothing left for you to do on this booking.' : 'Allowed from '.$booking->status->label().'.' }}</p></div>
                <div class="card-body">
                    @if ($declining)
                        <div data-crud-field="reason">
                            <label class="form-label" for="decline-reason">Reason <span class="text-danger" aria-hidden="true">*</span></label>
                            <textarea id="decline-reason" rows="3" class="form-control @error('reason') is-invalid @enderror" wire:model="reason" placeholder="The customer is shown exactly this text."></textarea>
                            @error('reason')<div class="d-block invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <p class="f-light f-12 mt-2 mb-0">{{ $payment->beforeCancellingForStaff() }}</p>
                        <div class="d-flex gap-2 mt-3">
                            <button type="button" class="btn btn-danger" wire:click="move({{ Js::from(BookingStatus::Declined->value) }})">Confirm decline</button>
                            <button type="button" class="btn btn-light" wire:click="cancelDecline">Cancel</button>
                        </div>
                    @else
                        <div class="d-grid gap-2">
                            @foreach ($moves as $target)
                                <button type="button" class="btn btn-{{ $target === BookingStatus::Declined ? 'outline-danger' : 'primary' }}"
                                    wire:click="move({{ Js::from($target->value) }})" wire:loading.attr="disabled"
                                    @disabled($tooEarly && in_array($target, [BookingStatus::InProgress, BookingStatus::Completed], true))>{{ $labels[$target->value] ?? $target->label() }}</button>
                            @endforeach
                        </div>
                        @if ($tooEarly && array_intersect([BookingStatus::InProgress->value, BookingStatus::Completed->value], array_column($moves, 'value')) !== [])
                            <p class="f-12 mb-0 mt-3" data-too-early>The job can be started and completed from {{ IstDate::date($booking->starts_at) }}.</p>
                        @endif
                        <p class="f-light f-12 mb-0 mt-3" data-next-step-money>{{ $payment->forProvider() }}@if (in_array(BookingStatus::Declined, $moves, true)) Decline with a reason if you cannot take it.@endif</p>
                    @endif
                </div>
            </div>

            @if ($canCancel)
                <div class="card border-danger">
                    <div class="card-header pb-0"><h5 class="mb-0">Cancel booking</h5>
                        <p class="f-light mb-0">Frees the slot. The customer sees "Cancelled by provider" and your reason.</p></div>
                    <div class="card-body">
                        @if ($cancelling)
                            <div data-crud-field="cancelReason">
                                <label class="form-label" for="cancelReason">Reason <span class="text-danger" aria-hidden="true">*</span></label>
                                <textarea id="cancelReason" rows="3" maxlength="500" class="form-control @error('cancelReason') is-invalid @enderror" wire:model="cancelReason" placeholder="5 to 500 characters. The customer is shown exactly this text."></textarea>
                                @error('cancelReason')<div class="d-block invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <p class="f-light f-12 mt-2 mb-0">{{ $payment->beforeCancellingForStaff() }}</p>
                            <div class="d-flex gap-2 mt-3">
                                <button type="button" class="btn btn-danger" wire:click="cancelBooking" wire:loading.attr="disabled">Confirm cancellation</button>
                                <button type="button" class="btn btn-light" wire:click="stopCancel">Keep booking</button>
                            </div>
                        @else
                            <button type="button" class="btn btn-outline-danger w-100" wire:click="startCancel">Cancel booking</button>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
