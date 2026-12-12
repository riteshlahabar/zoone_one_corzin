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
</div>
