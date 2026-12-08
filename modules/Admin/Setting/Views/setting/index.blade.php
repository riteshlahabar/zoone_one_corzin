{{-- Menu 11. A map of where every setting lives, not a second place to edit
     one. Nothing on this page writes anything. --}}
@php
    use App\Payment\Gateways\OfflineGateway;

    $live = ! $gateway instanceof OfflineGateway;
@endphp
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header pb-0">
                    <h4 class="mb-1">System settings</h4>
                    <p class="f-light mb-0">
                        Read-only. Each setting is shown with its current value and a link to
                        the screen that owns it, so no value has two places to be changed.
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Payments --}}
    <div class="row">
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header pb-0 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Payments</h5>
                    <span class="badge badge-light-{{ $live ? 'success' : 'warning' }}">
                        {{ $live ? 'Live gateway' : 'Offline gateway' }}
                    </span>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <span class="f-light">Bound driver</span>
                        <span class="f-w-500">{{ $gateway->key() }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="f-light">Configured driver</span>
                        <span class="f-w-500">{{ $configuredDriver }}</span>
                    </div>
                    <hr class="my-2">
                    <p class="f-light f-12 mb-0">
                        @if ($live)
                            A live driver is bound. Its keys are read from the server
                            environment and are never shown here or stored in the database.
                        @else
                            Razorpay is not open yet, so <code>OfflineGateway</code> is bound and
                            every payment is captured without a provider. The whole flow sits
                            behind <code>Contracts\PaymentGateway</code>, so switching is one
                            value in the environment and nothing else.
                        @endif
                    </p>
                    <p class="f-light f-12 mb-0 mt-2">
                        Changed in <code>PAYMENT_DRIVER</code> in the server environment, never
                        from this panel — a gateway an operator could switch from a browser
                        would be a way to divert payments.
                    </p>
                </div>
            </div>
        </div>

        {{-- The things that do not exist, said plainly --}}
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header pb-0">
                    <h5 class="mb-0">Not settings</h5>
                </div>
                <div class="card-body">
                    <p class="mb-2"><span class="f-w-600">Tax rates.</span>
                        <span class="f-light">There is no tax column on an order or a line —
                            listed prices are inclusive, and the storefront says so. A rate
                            stored here would be a number nothing reads.</span>
                    </p>
                    <p class="mb-2"><span class="f-w-600">Platform fee rules.</span>
                        <span class="f-light">In v1 the store that charges the delivery fee is
                            the store that drives, so the fee is part of what the seller is
                            owed and the platform takes no cut of it.</span>
                    </p>
                    <p class="mb-0"><span class="f-w-600">Commission.</span>
                        <span class="f-light">Not a single setting but dated slabs, with
                            per-store overrides —</span>
                        <a href="{{ route('admin.commission.index') }}" wire:navigate>commission</a>.
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Mail. The one setting on this page with a form behind it, because
         outgoing SMTP had no owner anywhere and login codes ride on it. --}}
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body d-flex flex-wrap gap-3 align-items-center">
                    <div>
                        <p class="f-light f-12 mb-1">Outgoing mail</p>
                        <h5 class="mb-0">
                            {{ $mail?->host ?? 'Not configured' }}
                            <span class="badge badge-light-{{ $mail ? 'success' : 'warning' }} ms-1">
                                {{ $mail ? 'SMTP saved' : 'Using the environment' }}
                            </span>
                        </h5>
                    </div>
                    <p class="f-light mb-0" style="max-width:38rem">
                        @if ($mail)
                            Sending as <code>{{ $mail->from_address }}</code> through port
                            {{ $mail->port }}. Every login code, order mail and seller notification
                            leaves through this one account — there is no per-seller sender, because a
                            code authenticates a person to the platform and not to a store.
                        @else
                            No SMTP account saved, so mail follows <code>MAIL_*</code> in the server
                            environment — which is <code>log</code> by default, meaning nothing is
                            actually delivered and email login codes cannot arrive.
                        @endif
                    </p>
                    <a href="{{ route('admin.setting.mail') }}" class="btn btn-outline-primary btn-sm ms-auto"
                        wire:navigate>
                        {{ $mail ? 'Edit mail settings' : 'Set up mail' }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Minimum order, per vertical --}}
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header pb-0">
                    <h5 class="mb-0">Minimum order and fulfilment, per vertical</h5>
                    <p class="f-light mb-0">
                        A vertical is a row, never code. These are its settings.
                    </p>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordernone align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col">Vertical</th>
                                    <th scope="col">Display</th>
                                    <th scope="col">Fulfilment</th>
                                    <th scope="col" class="text-end">Minimum order</th>
                                    <th scope="col">Default commission</th>
                                    <th scope="col" class="text-center">Active</th>
                                    <th scope="col" class="text-end">Edit</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($verticals as $vertical)
                                    <tr>
                                        <td class="f-w-500">{{ $vertical->name }}</td>
                                        <td>{{ $vertical->display_mode->label() }}</td>
                                        <td>{{ $vertical->delivery_type->label() }}</td>
                                        <td class="text-end">{{ $vertical->minOrder()->format() }}</td>
                                        <td>
                                            {{ $vertical->defaultCommissionSlab?->name ?? '—' }}
                                            @if ($vertical->defaultCommissionSlab)
                                                <span
                                                    class="f-light">({{ $vertical->defaultCommissionSlab->ratePercent() }})</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span
                                                class="badge badge-light-{{ $vertical->is_active ? 'success' : 'secondary' }}">
                                                {{ $vertical->is_active ? 'Yes' : 'No' }}
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <a href="{{ route('admin.super-category.edit', ['id' => $vertical->id]) }}"
                                                class="btn btn-outline-primary btn-sm" wire:navigate>Edit</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4 f-light">
                                            No verticals yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Per-store settings --}}
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body d-flex flex-wrap gap-3 align-items-center">
                    <div>
                        <p class="f-light f-12 mb-1">Per-store settings</p>
                        <h5 class="mb-0">{{ $storeCount }} {{ Str::plural('store', $storeCount) }}</h5>
                    </div>
                    <p class="f-light mb-0" style="max-width:40rem">
                        Delivery fee, minimum order, delivery radius, opening hours and the
                        shutter are each store's own, set per store rather than centrally —
                        the store is the one that drives and the one that opens.
                    </p>
                    <a href="{{ route('admin.seller.index') }}" class="btn btn-outline-primary btn-sm ms-auto"
                        wire:navigate>Open the seller list</a>
                </div>
            </div>
        </div>
    </div>
</div>
