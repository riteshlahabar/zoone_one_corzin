@php
    use App\Support\IstDate;
    use App\Support\ReturnStreak;
@endphp
<div>
    {{-- Allowing sign-in happens over a Livewire update and the layout's banner is only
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
                            {{ $customer->canSignIn() ? 'Active' : 'Sign-in off' }}
                        </span>
                    </div>

                    <div class="card-body">
                        <div class="statgrid mb-0">
                            <x-panel.stat-card label="Orders placed" :value="$rows->total()" icon="fa-bag-shopping" tone="primary" />
                            <x-panel.stat-card label="Returns in a row" :value="$returnStreak" icon="fa-rotate-left"
                                :tone="$returnStreak >= ReturnStreak::NOTICE_AT ? 'warning' : 'secondary'"
                                :hint="'Sellers see a notice from '.ReturnStreak::NOTICE_AT" />
                            <x-panel.stat-card label="Addresses on file" :value="$customer->addresses()->count()" icon="fa-location-dot" tone="info" />
                            <x-panel.stat-card label="Email verified" icon="fa-envelope-circle-check"
                                :value="$customer->email_verified_at ? IstDate::date($customer->email_verified_at) : 'No'"
                                :tone="$customer->email_verified_at ? 'success' : 'warning'" />
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                {{-- Only for an account blocked before customer blocking was removed. --}}
                @unless ($customer->canSignIn())
                    <div class="card">
                        <div class="card-header pb-0">
                            <h5 class="mb-0">Account access</h5>
                        </div>
                        <div class="card-body">
                            <p class="f-light mb-3">
                                Sign-in was turned off for this account earlier. Customers
                                are no longer blocked, so you can allow it again.
                            </p>
                            <button type="button" class="btn btn-success btn-sm"
                                wire:click="allowSignIn" wire:loading.attr="disabled">
                                <i data-feather="check-circle" class="me-1"></i> Allow sign-in again
                            </button>
                        </div>
                    </div>
                @endunless

                <a href="{{ route('admin.customer.index') }}" class="btn btn-link p-0" wire:navigate>
                    ← Back to customers
                </a>
            </div>
        </div>
    </div>

    {{-- The history itself, with the kit's filters, pagination and exports. --}}
    @include('crud.table-page', ['config' => $config, 'rows' => $rows])

    @include('admin::customer._returns')

    {{-- Point 83: service booking history. --}}
    <div class="container-fluid">
        <div class="card" data-customer-bookings>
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
</div>
