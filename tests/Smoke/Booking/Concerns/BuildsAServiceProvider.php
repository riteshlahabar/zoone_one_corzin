<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking\Concerns;

use App\Actions\Booking\Data\ServicePackageData;
use App\Actions\Booking\SaveServicePackageAction;
use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\PublishOwnItemAction;
use App\Actions\Catalog\UpsertItemAction;
use App\Booking\StoredTime;
use App\Enums\BusinessType;
use App\Enums\ItemKind;
use App\Enums\UserRole;
use App\Models\Address;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Item;
use App\Models\ProviderSlot;
use App\Models\User;
use Tests\Smoke\Concerns\BuildsASellerStore;

/**
 * An approved provider in the Services super-category: one service with two
 * packages, a daily slot template, and a customer with an address inside the
 * provider's zone. Every row goes through the real actions.
 */
trait BuildsAServiceProvider
{
    use BuildsASellerStore;

    private Category $serviceCategory;

    private Item $service;

    private Item $basic;

    private Item $deep;

    private User $customer;

    private Address $home;

    private function buildServiceProvider(string $prefix): void
    {
        $this->buildApprovedStore($prefix, BusinessType::Service);

        $this->serviceCategory = Category::query()->create([
            'parent_id' => $this->marketplaceCategory->id,
            'name' => 'Home Cleaning',
            'slug' => 'home-cleaning',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $moderator = User::query()->create([
            'name' => 'Service Moderator', 'email' => "{$prefix}-mod@zooneone.test",
            'password' => 'password', 'role' => UserRole::Admin, 'is_active' => true,
        ]);

        $service = app(UpsertItemAction::class)->handle(ItemData::fromArray([
            'seller_id' => $this->store->id,
            // A service is saved as one, as ServiceForm does: only products wait for approval.
            'kind' => ItemKind::Service,
            'category_id' => $this->serviceCategory->id,
            'name' => 'Deep Home Cleaning',
            'unit_label' => 'service',
            'description' => 'Kitchen, bathrooms and every room.',
            'price_rupees' => '1499.00',
        ]));
        // A service before it is published: only products wait for approval.
        $service->forceFill(['kind' => ItemKind::Service->value, 'visit_fee_paise' => 4900])->save();
        $this->service = app(PublishOwnItemAction::class)->handle($service, $moderator);

        $save = app(SaveServicePackageAction::class);
        $this->basic = $save->handle($this->service, $this->package('Basic', '1499', '1999', 120, 180));
        $this->deep = $save->handle($this->service, $this->package('Premium', '3499', null, 240, 300));

        foreach (range(1, 7) as $day) {
            foreach (['09:00', '13:00', '17:00'] as $time) {
                ProviderSlot::query()->create(['seller_id' => $this->store->id, 'weekday' => $day, 'starts_at' => $time.':00', 'capacity' => 1]);
            }
        }

        $this->customer = User::query()->create([
            'name' => 'Asha Customer', 'email' => "{$prefix}-customer@zooneone.test", 'phone' => '9811122233',
            'password' => 'password', 'role' => UserRole::Customer, 'is_active' => true,
        ]);

        $this->home = new Address;
        $this->home->forceFill([
            'customer_id' => $this->customer->id, 'label' => 'Home', 'contact_name' => 'Asha',
            'contact_phone' => '9811122233', 'address_line' => '12 MG Road', 'city' => 'Pune',
            'pincode' => '411001', 'lat' => '18.5210000', 'lng' => '73.8570000', 'is_default' => true,
        ])->save();
    }

    /** The booked day has come: a job can only be started and completed from then. */
    private function onItsDay(Booking $booking): Booking
    {
        $booking->forceFill(['starts_at' => StoredTime::now()])->save();

        return $booking;
    }

    private function package(string $name, string $price, ?string $compare, int $min, int $max): ServicePackageData
    {
        return ServicePackageData::fromArray([
            'name' => $name, 'price_rupees' => $price, 'compare_at_rupees' => $compare,
            'duration_min_minutes' => $min, 'duration_max_minutes' => $max,
        ]);
    }
}
