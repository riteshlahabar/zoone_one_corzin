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
    <div class="statgrid">
        <x-panel.stat-card label="Online payments" :value="$live ? 'On — Razorpay' : 'Off — cash / offline'"
            icon="fa-credit-card" :tone="$live ? 'success' : 'warning'">
            <span class="badge badge-light-{{ $live ? 'success' : 'warning' }}">{{ $live ? 'Live' : 'Offline' }}</span>
        </x-panel.stat-card>
        <x-panel.stat-card label="Outgoing mail" :value="$mail?->from_address ?? 'Set up mail to send login codes'"
            icon="fa-envelope" :tone="$mail ? 'info' : 'warning'">
            <a href="{{ route('admin.setting.mail') }}" class="btn btn-outline-primary btn-sm" wire:navigate>
                {{ $mail ? 'Edit' : 'Set up' }}
            </a>
        </x-panel.stat-card>
    </div>

    <div class="statgrid">
        @foreach ($cards as [$title, $about, $route, $icon])
            <x-panel.link-card :$title :$about :$icon
                :tone="['primary', 'info', 'success', 'warning'][$loop->index % 4]" :href="route($route)" />
        @endforeach
    </div>
</div>
