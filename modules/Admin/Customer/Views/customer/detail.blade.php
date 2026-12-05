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
</div>
