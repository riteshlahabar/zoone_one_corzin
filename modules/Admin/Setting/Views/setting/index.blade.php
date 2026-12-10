{{-- System settings: one card per setting, each linking to the screen that changes it. --}}
@php
    use App\Payment\Gateways\OfflineGateway;

    $live = ! $gateway instanceof OfflineGateway;
    $cards = [
        ['Business settings', 'Name, logo, contact, social links, seller signup and maintenance switches.', 'admin.setting.business', 'fa-store'],
        ['Content pages', 'Terms, privacy, refund, about and seller terms shown in the footer.', 'admin.cms.index', 'fa-file-lines'],
        ['Subscription plans', 'Plans sellers buy to stay live.', 'admin.subscription.plan.index', 'fa-crown'],
        ['Commission', 'What the platform takes on each order.', 'admin.commission.index', 'fa-percent'],
        ['GST rates', 'Rates sellers pick for their products.', 'admin.gst.index', 'fa-file-invoice'],
        ['Review settings', 'Which stores show as top-rated on the home page.', 'admin.setting.reviews', 'fa-star'],
        ['Pincodes', 'India pincode list and how many sellers cover each.', 'admin.pincode.index', 'fa-location-dot'],
        ['Sellers', $storeCount . ' ' . Str::plural('store', $storeCount) . ' — delivery fee, hours and radius are set per store.', 'admin.seller.index', 'fa-store'],
    ];
@endphp
<div class="container-fluid">
    <div class="row">
        <div class="col-xl-6">
            <div class="card">
                <div class="card-body d-flex justify-content-between align-items-center gap-3">
                    <div>
                        <p class="f-light f-12 mb-1">Online payments</p>
                        <h5 class="mb-0">{{ $live ? 'On — Razorpay' : 'Off — cash / offline' }}</h5>
                    </div>
                    <span class="badge badge-light-{{ $live ? 'success' : 'warning' }}">{{ $live ? 'Live' : 'Offline' }}</span>
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card">
                <div class="card-body d-flex justify-content-between align-items-center gap-3">
                    <div>
                        <p class="f-light f-12 mb-1">Outgoing mail</p>
                        <h5 class="mb-0">{{ $mail?->from_address ?? 'Set up mail to send login codes' }}</h5>
                    </div>
                    <a href="{{ route('admin.setting.mail') }}" class="btn btn-outline-primary btn-sm" wire:navigate>
                        {{ $mail ? 'Edit' : 'Set up' }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        @foreach ($cards as [$title, $about, $route, $icon])
            <div class="col-xl-4 col-md-6">
                <a href="{{ route($route) }}" class="card text-reset" wire:navigate>
                    <div class="card-body d-flex gap-3 align-items-start">
                        <i class="fa-solid {{ $icon }} fs-4 text-primary mt-1" aria-hidden="true"></i>
                        <div>
                            <h6 class="mb-1">{{ $title }}</h6>
                            <p class="f-light mb-0 f-12">{{ $about }}</p>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header pb-0">
                    <h5 class="mb-0">Minimum order and delivery, per vertical</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordernone align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col">Vertical</th>
                                    <th scope="col">Type</th>
                                    <th scope="col">Delivery</th>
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
                                        <td>{{ $vertical->type?->label() ?? '—' }}</td>
                                        <td>{{ $vertical->delivery_type->label() }}</td>
                                        <td class="text-end">{{ $vertical->minOrder()->format() }}</td>
                                        <td>
                                            {{ $vertical->defaultCommissionSlab?->name ?? '—' }}
                                            @if ($vertical->defaultCommissionSlab)
                                                <span class="f-light">({{ $vertical->defaultCommissionSlab->ratePercent() }})</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span class="badge badge-light-{{ $vertical->is_active ? 'success' : 'secondary' }}">
                                                {{ $vertical->is_active ? 'Yes' : 'No' }}
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <a href="{{ route('admin.super-category.edit', ['id' => $vertical->id]) }}"
                                                class="btn btn-outline-primary btn-sm" wire:navigate>Edit</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center py-4 f-light">No verticals yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
