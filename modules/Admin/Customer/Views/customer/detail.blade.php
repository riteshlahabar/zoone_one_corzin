@php
    use App\Support\IstDate;
@endphp
<div>
    {{-- Blocking happens over a Livewire update and the layout's banner is only
         rendered on a full page load, so the outcome is reported here. --}}
    <div class="container-fluid">
        @include('cuba.layouts.flash')

        <div class="row">
            <div class="col-xl-8">
                <div class="card">
                    <div
                        class="card-header pb-0 d-flex justify-content-between align-items-start flex-wrap gap-2">
                        <div>
                            <h4 class="mb-1">{{ $customer->name }}</h4>
                            <p class="f-light mb-0">
                                {{ $customer->email }}
                                · {{ $customer->phone ?: 'no phone on file' }}
                                · joined {{ IstDate::date($customer->created_at) }}
                            </p>
                        </div>
                        <span
                            class="badge badge-light-{{ $customer->canSignIn() ? 'success' : 'danger' }} f-14">
                            {{ $customer->canSignIn() ? 'Active' : 'Blocked' }}
                        </span>
                    </div>

                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <p class="f-light f-12 mb-1">Orders placed</p>
                                <h5 class="mb-0">{{ $rows->total() }}</h5>
                            </div>
                            <div class="col-md-4">
                                <p class="f-light f-12 mb-1">Addresses on file</p>
                                <h5 class="mb-0">{{ $customer->addresses()->count() }}</h5>
                            </div>
                            <div class="col-md-4">
                                <p class="f-light f-12 mb-1">Email verified</p>
                                <h5 class="mb-0">
                                    {{ $customer->email_verified_at ? IstDate::date($customer->email_verified_at) : 'No' }}
                                </h5>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- The one decision admin has over an account --}}
            <div class="col-xl-4">
                <div class="card">
                    <div class="card-header pb-0">
                        <h5 class="mb-0">Account access</h5>
                    </div>
                    <div class="card-body">
                        @if ($customer->canSignIn())
                            <p class="f-light mb-3">
                                Blocking signs this account out and refuses its password at
                                sign-in. Orders already placed are untouched — cancel or
                                refund those from the order console.
                            </p>
                            <button type="button" class="btn btn-danger btn-sm" data-crud-confirm
                                data-crud-title="Block this customer?"
                                data-crud-message="{{ $customer->name }} will be signed out and cannot sign in again until you unblock them. This is reversible."
                                data-crud-button="Block" data-crud-method="blockCustomer">
                                <i data-feather="slash" class="me-1"></i> Block this customer
                            </button>
                        @else
                            <p class="f-light mb-3">
                                This account is blocked: its password opens no session, and
                                any session it had is already gone.
                            </p>
                            <button type="button" class="btn btn-success btn-sm"
                                wire:click="unblockCustomer" wire:loading.attr="disabled">
                                <i data-feather="check-circle" class="me-1"></i> Let them sign in again
                            </button>
                        @endif
                    </div>
                </div>

                <a href="{{ route('admin.customer.index') }}" class="btn btn-link p-0" wire:navigate>
                    ← Back to customers
                </a>
            </div>
        </div>
    </div>

    {{-- The history itself, with the kit's filters, pagination and exports. --}}
    @include('crud.table-page', ['config' => $config, 'rows' => $rows])

    {{-- Point 83: service booking history. --}}
    <div class="card mt-3" data-customer-bookings>
        <div class="card-header pb-0"><h5 class="mb-0">Service bookings</h5></div>
        <div class="card-body table-responsive">
            <table class="table table-sm mb-0">
                <thead><tr><th>Booking</th><th>Service</th><th>Provider</th><th>Scheduled</th><th class="text-end">Total</th><th>Payment</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($bookings as $b)
                        <tr>
                            <td><a href="{{ route('admin.booking.show', ['id' => $b->id]) }}" wire:navigate>{{ $b->reference }}</a></td>
                            <td>{{ $b->service_name }}</td>
                            <td>{{ $b->seller?->store_name }}</td>
                            <td>{{ \App\Support\IstDate::dateTime($b->starts_at) }}</td>
                            <td class="text-end">{{ $b->total()->format() }}</td>
                            <td>{{ $b->paymentMethodLabel() }}</td>
                            <td><span class="badge badge-light-{{ $b->status->colour() }}">{{ $b->status->label() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="f-light">No bookings.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
