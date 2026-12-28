<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking\Concerns;

use App\Actions\Booking\Data\ChosenService;
use App\Actions\Booking\Data\PlaceBookingData;
use App\Actions\Booking\PlaceBookingAction;
use App\Actions\Booking\SaveServicePackageAction;
use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\PublishOwnItemAction;
use App\Actions\Catalog\UpsertItemAction;
use App\Enums\BusinessType;
use App\Enums\ItemKind;
use App\Enums\ServiceLocation;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Category;
use App\Models\CommissionSlab;
use App\Models\Item;
use App\Models\Seller;
use App\Models\User;
use App\Support\IstDate;

/**
 * More services beside the ₹1,499, 3-hour one of BuildsAServiceProvider:
 * Sofa Cleaning (₹300, 45 min or ₹600, 75 min; visit fee ₹99) in a category
 * charged 20% + ₹5, where the shop's own category is charged 10%.
 * Needs BuildsAServiceProvider and SetsBookingRules.
 */
trait BooksSeveralServices
{
    private Category $upholstery;

    private Item $sofa;

    private Item $small;

    private Item $large;

    private function buildSofaCleaning(): void
    {
        $root = Category::query()->create([
            'business_type' => BusinessType::Service->value, 'name' => 'Furniture', 'slug' => 'furniture', 'sort_order' => 5, 'is_active' => true,
        ]);
        $this->upholstery = Category::query()->create([
            'parent_id' => $root->id, 'name' => 'Upholstery', 'slug' => 'upholstery', 'sort_order' => 1, 'is_active' => true,
        ]);
        CommissionSlab::query()->create([
            'name' => 'Furniture', 'category_id' => $root->id, 'rate_bps' => 2000, 'flat_fee_paise' => 500,
            'effective_from' => IstDate::today(), 'is_active' => true,
        ]);
        $this->store->extraCategories()->attach($root->id);

        $this->service->forceFill(['serves_at_provider' => true])->save();
        $this->sofa = $this->addService('Sofa Cleaning', $this->upholstery, 9900);
        $this->small = $this->addPackage($this->sofa, 'Small', '300', 30, 45);
        $this->large = $this->addPackage($this->sofa, 'Large', '600', 60, 75);
    }

    private function addService(string $name, Category $category, int $visitFeePaise = 0, ?Seller $store = null): Item
    {
        $service = app(UpsertItemAction::class)->handle(ItemData::fromArray([
            'seller_id' => ($store ?? $this->store)->id, 'kind' => ItemKind::Service, 'category_id' => $category->id,
            'name' => $name, 'unit_label' => 'service', 'description' => $name, 'price_rupees' => '100.00',
        ]));
        $service->forceFill([
            'kind' => ItemKind::Service->value, 'visit_fee_paise' => $visitFeePaise,
            'serves_at_customer' => true, 'serves_at_provider' => true,
        ])->save();

        return app(PublishOwnItemAction::class)->handle($service, User::query()->where('role', UserRole::Admin->value)->firstOrFail());
    }

    private function addPackage(Item $service, string $name, string $price, int $min, int $max): Item
    {
        return app(SaveServicePackageAction::class)->handle($service, $this->package($name, $price, null, $min, $max));
    }

    /** Another shop with one bookable service of its own. */
    private function rivalService(): Item
    {
        $owner = User::query()->create([
            'name' => 'Rival', 'email' => 'rival-owner@zooneone.test', 'password' => 'password', 'role' => UserRole::Seller, 'is_active' => true,
        ]);
        $rival = $this->store->replicate();
        $rival->forceFill(['user_id' => $owner->id, 'slug' => 'rival-shop', 'store_name' => 'Rival Shop'])->save();
        $service = $this->addService('Rival Cleaning', $this->serviceCategory, 0, $rival);
        $this->addPackage($service, 'Cheap', '1', 15, 15);

        return $service->load('packages');
    }

    /** @param  list<ChosenService>  $others */
    private function bookTogether(array $others, string $time = '09:00', ?string $coupon = null, bool $online = false, ServiceLocation $at = ServiceLocation::AtCustomer): Booking
    {
        return app(PlaceBookingAction::class)->handle(new PlaceBookingData(
            customerId: $this->customer->id,
            serviceId: $this->service->id,
            packageId: $this->basic->id,
            location: $at,
            addressId: $at === ServiceLocation::AtCustomer ? $this->home->id : null,
            startsAt: $this->tomorrowAt($time),
            couponCode: $coupon,
            payOnline: $online,
            others: $others,
        ));
    }

    private function withSofa(?Item $package = null): ChosenService
    {
        return new ChosenService((int) $this->sofa->id, (int) ($package ?? $this->small)->id);
    }
}
