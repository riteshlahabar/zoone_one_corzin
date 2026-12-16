@php
    use App\Enums\OrderStatus;
    use App\Support\IstDate;
    use App\Support\Money;
@endphp
<div class="container-fluid">
    @if ($returnNotice)
        <div class="alert alert-light-warning" role="status" data-return-notice>
            <p class="mb-0 f-w-600"><i class="fa-solid fa-circle-info me-1" aria-hidden="true"></i>{{ $returnNotice }}</p>
            <p class="mb-0">For your information. You can accept or reject this order as usual.</p>
        </div>
    @endif

    <div class="row">
        {{-- The order --}}
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header pb-0 d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <div>
                        <h4 class="mb-1">{{ $order->order_number }}
                            @if (app(\App\Invoice\GstInvoice::class)->isAvailable($order))
                                <a href="{{ route('seller.order.invoice', ['id' => $order->id]) }}" class="btn btn-outline-primary btn-xs ms-2 align-middle"><i class="fa-solid fa-file-invoice me-1"></i>Invoice</a>
                            @endif
                        </h4>
                        <p class="f-light mb-0">
                            {{ $order->customer->name }} ·
                            {{ $order->contact_phone ?? 'no phone on file' }} ·
                            placed {{ IstDate::dateTime($order->placed_at) ?: 'not yet' }}
                        </p>
                    </div>
                    <span class="badge badge-light-{{ $order->status->colour() }} f-14">
                        {{ $order->statusLabel() }}
                    </span>
                </div>

                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordernone">
                            <thead class="bg-light">
                                <tr>
                                    <th scope="col">Item</th>
                                    <th scope="col">Unit</th>
                                    <th scope="col" class="text-end">Price</th>
                                    <th scope="col" class="text-center">Qty</th>
                                    <th scope="col" class="text-end">Line total</th>
                                </tr>
                            </thead>
                            <tbody>
                                {{-- Every value here is the snapshot taken at placement, not
                                     today's catalog: a later price edit must never rewrite
                                     what the customer was actually charged. --}}
                                @php $refund = $order->refundGiven(); @endphp
                                @foreach ($order->lines as $line)
                                    <tr>
                                        <td>
                                            {{ $line->item_name }}
                                            @if ($refunded = $refund?->line($line))
                                                <span class="badge badge-light-danger d-inline-block">Refunded &times; {{ $refunded->qty }}: {{ $refunded->amount()->format() }}</span>
                                            @endif
                                            @if ($line->sku)
                                                <span class="f-light f-12 d-block">{{ $line->sku }}</span>
                                            @endif
                                        </td>
                                        <td>{{ $line->unit_label }}</td>
                                        <td class="text-end">
                                            {{ Money::fromPaise((int) $line->unit_price_paise)->format() }}
                                        </td>
                                        <td class="text-center">{{ $line->quantity }}</td>
                                        <td class="text-end">
                                            {{ Money::fromPaise((int) $line->line_total_paise)->format() }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="4" class="text-end f-light">Items</td>
                                    <td class="text-end">{{ $order->itemsTotal()->format() }}</td>
                                </tr>
                                @unless ($order->discount()->isZero())
                                    <tr>
                                        <td colspan="4" class="text-end f-light">Your coupon {{ $order->coupon_code }}</td>
                                        <td class="text-end text-success">&minus; {{ $order->discount()->format() }}</td>
                                    </tr>
                                @endunless
                                <tr>
                                    <td colspan="4" class="text-end f-light">Delivery</td>
                                    <td class="text-end">{{ $order->deliveryFee()->format() }}</td>
                                </tr>
                                <tr>
                                    <td colspan="4" class="text-end f-w-600">Customer paid</td>
                                    <td class="text-end f-w-600">{{ $order->grandTotal()->format() }}</td>
                                </tr>
                                @if ($refund)
                                    <tr>
                                        <td colspan="4" class="text-end text-danger">Refunded{{ $refund->deliveryFee->isZero() ? '' : ', delivery included' }}</td>
                                        <td class="text-end text-danger">&minus; {{ $order->refundedAmount()->format() }}</td>
                                    </tr>
                                @endif
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Fulfilment --}}
            <div class="card">
                <div class="card-header pb-0">
                    <h5 class="mb-0">{{ $order->delivery_type->label() }}</h5>
                </div>
                <div class="card-body">
                    @if ($order->needsDeliveryAddress())
                        <p class="f-light f-12 mb-1">Deliver to</p>
                        <p class="mb-0 f-w-500">{{ $order->delivery_name }} · {{ $order->delivery_phone }}</p>
                        <p class="mb-0">{{ $order->deliveryAddress() ?? 'No address was recorded.' }}</p>
                    @else
                        <p class="mb-0">The customer collects this from your store, so there is no delivery address.</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- What this store may do next --}}
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header pb-0">
                    <h5 class="mb-0">Next step</h5>
                    <p class="f-light mb-0">
                        @if ($moves === [])
                            Nothing left for you to do on this order.
                        @else
                            Allowed from {{ $order->statusLabel() }}.
                        @endif
                    </p>
                </div>

                <div class="card-body">
                    @if ($pendingTarget === OrderStatus::Rejected->value)
                        <div data-crud-field="reason">
                            <label class="form-label" for="reject-reason">
                                Reason <span class="text-danger" aria-hidden="true">*</span>
                            </label>
                            <textarea id="reject-reason" rows="4"
                                class="form-control @error('reason') is-invalid @enderror" wire:model="reason"
                                placeholder="The customer is shown exactly this text."></textarea>
                            @error('reason')
                                <div class="d-block invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex gap-2 mt-3">
                            <button type="button" class="btn btn-danger"
                                wire:click="move({{ Js::from(OrderStatus::Rejected->value) }})">
                                Confirm rejection
                            </button>
                            <button type="button" class="btn btn-light" wire:click="cancelReason">Cancel</button>
                        </div>
                    @else
                        <div class="d-grid gap-2">
                            {{-- Generated from OrderStateMachine, never a hardcoded list. --}}
                            @foreach ($moves as $target)
                                <button type="button"
                                    class="btn btn-{{ $target === OrderStatus::Rejected ? 'outline-danger' : 'primary' }}"
                                    wire:click="move({{ Js::from($target->value) }})" wire:loading.attr="disabled">
                                    {{ $labels[$target->value] }}
                                </button>
                            @endforeach
                        </div>

                        @if ($moves === [])
                            <p class="f-light f-12 mb-0">
                                A finished order cannot be reopened from this panel. Contact ZooneOne support if
                                something about it is wrong.
                            </p>
                        @else
                            <p class="f-light f-12 mb-0 mt-3">
                                A seller cannot cancel an order. Reject it with a reason instead, and the customer is
                                refunded.
                            </p>
                        @endif
                    @endif
                </div>
            </div>

            {{-- Earnings --}}
            <div class="card">
                <div class="card-header pb-0">
                    <h5 class="mb-0">Your earnings</h5>
                    <p class="f-light mb-0">Fixed when the order was placed.</p>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <span class="f-light">Items</span>
                        <span>{{ $order->itemsTotal()->format() }}</span>
                    </div>
                    @unless ($order->discount()->isZero())
                        <div class="d-flex justify-content-between">
                            <span class="f-light">Your coupon {{ $order->coupon_code }}</span>
                            <span>&minus; {{ $order->discount()->format() }}</span>
                        </div>
                    @endunless
                    <div class="d-flex justify-content-between">
                        <span class="f-light">ZooneOne commission</span>
                        <span>&minus; {{ $order->commissionTotal()->format() }}</span>
                    </div>
                    @if ($part = $order->partRefund())
                        <div class="d-flex justify-content-between text-danger">
                            <span>Refunded products</span>
                            <span>&minus; {{ $part->amount->format() }}</span>
                        </div>
                        <div class="d-flex justify-content-between text-danger">
                            <span>Commission given back</span>
                            <span>{{ $part->commission->format() }}</span>
                        </div>
                    @elseif ($order->endedWithoutEarning())
                        <div class="d-flex justify-content-between text-danger">
                            <span>{{ $order->status === OrderStatus::Refunded ? 'Given back with the refund' : 'Not earned: order '.strtolower($order->statusLabel()) }}</span>
                            <span>&minus; {{ $order->sellerPayout()->format() }}</span>
                        </div>
                    @endif
                    <hr class="my-2">
                    <div class="d-flex justify-content-between f-w-600">
                        <span>Payout{{ $part || $order->status === OrderStatus::Refunded ? ' after refund' : '' }}</span>
                        <span>{{ $order->netPayout()->format() }}</span>
                    </div>
                    <p class="f-light f-12 mb-0 mt-3">
                        @if ($order->isPayoutEligible())
                            Delivered, so this counts towards your next settlement.
                        @elseif ($order->endedWithoutEarning())
                            Nothing is paid out for this order.
                        @else
                            Counts towards a settlement only once the order is delivered.
                        @endif
                    </p>
                </div>
            </div>

            @if ($order->status_reason)
                <div class="card">
                    <div class="card-body">
                        <p class="f-light f-12 mb-1">Last decision</p>
                        <p class="mb-0">
                            {{ $order->status_reason }}
                            <span class="f-light d-block f-12">
                                {{ IstDate::dateTime($order->status_changed_at) }}
                            </span>
                        </p>
                    </div>
                </div>
            @endif

            <a href="{{ route('seller.order.incoming') }}" class="btn btn-link p-0" wire:navigate>&larr; Back to
                orders</a>
        </div>
    </div>
</div>
