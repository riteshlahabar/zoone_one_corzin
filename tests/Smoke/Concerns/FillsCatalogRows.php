<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Enums\AttributeInputType;
use App\Enums\BusinessType;
use App\Enums\CouponAppliesTo;
use App\Enums\CouponType;
use App\Enums\FoodType;
use App\Enums\HomeBannerLinkType;
use App\Enums\ItemStatus;
use App\Enums\PageBannerPage;
use App\Places\PriceRange;

/** Listings, coupons, banners, pages and other catalog rows of every type. Part of BuildsEveryStatus. */
trait FillsCatalogRows
{
    private function fillCatalogRows(): void
    {
        foreach (ItemStatus::cases() as $index => $status) {
            $this->rowItem($this->store, $this->category, 'Listing '.$index, [
                'status' => $status->value, 'food_type' => $this->pick(FoodType::cases(), $index)->value,
                'status_reason' => 'The photo is blurred', 'is_stock_blocked' => $index === 2, 'is_in_stock' => $index !== 1,
            ]);
        }

        foreach (AttributeInputType::cases() as $index => $type) {
            $id = $this->row('attributes', [
                'category_id' => $this->category->id, 'name' => 'Detail '.$index, 'input_type' => $type->value, 'sort_order' => $index,
            ]);
            $this->row('attribute_options', ['attribute_id' => $id, 'value' => 'Small', 'sort_order' => 0]);
        }

        foreach (HomeBannerLinkType::cases() as $index => $type) {
            $this->row('home_banners', [
                'image_path' => 'banners/banner-'.$index.'.jpg', 'mobile_image_path' => 'banners/mobile-'.$index.'.jpg',
                'link_type' => $type->value, 'link_url' => $type === HomeBannerLinkType::Url ? 'https://example.test/offer' : null,
                'link_target_id' => $type === HomeBannerLinkType::Store ? $this->store->id : null,
            ]);
        }

        foreach (PageBannerPage::cases() as $index => $page) {
            $this->row('page_banners', ['page' => $page->value, 'image_path' => 'banners/page-'.$index.'.jpg', 'is_active' => true]);
        }

        foreach (CouponAppliesTo::cases() as $index => $appliesTo) {
            $this->row('coupons', [
                'seller_id' => $this->store->id, 'code' => 'SAVE'.($index + 10), 'title' => 'Festive saving', 'applies_to' => $appliesTo->value,
                'type' => $this->pick(CouponType::cases(), $index)->value, 'percent_off' => 10, 'flat_off' => 50, 'max_discount' => 100,
                'starts_at' => now()->subDay(), 'ends_at' => now()->addWeek(), 'blocked_at' => $index === 2 ? now() : null,
            ]);
        }

        foreach (BusinessType::cases() as $index => $type) {
            $this->row('commission_slabs', [
                'name' => 'Rate '.$index, 'business_type' => $type->value, 'rate_bps' => 800 + $index, 'effective_from' => now()->toDateString(),
            ]);
        }

        $this->row('pincodes', ['pincode' => '411001', 'lat' => '18.5204', 'lng' => '73.8567', 'city' => 'Pune', 'state' => 'Maharashtra']);
        $this->row('booking_questions', ['category_id' => $this->service->category_id, 'label' => 'Rooms', 'options' => '["One","Two"]']);
        $this->row('wishlist_items', ['customer_id' => $this->customer->id, 'item_id' => $this->item->id]);
        $this->row('favourite_stores', ['customer_id' => $this->customer->id, 'seller_id' => $this->store->id]);
        $this->row('recently_viewed_items', ['customer_id' => $this->customer->id, 'item_id' => $this->item->id, 'viewed_at' => now()], false);

        $this->fillPlaceRows();
    }

    /** One nearby place per price range, under the services root, with its hours. */
    private function fillPlaceRows(): void
    {
        foreach (PriceRange::cases() as $index => $range) {
            $place = $this->row('places', [
                'name' => 'Lake Garden '.$index, 'category_id' => $this->service->category->parent_id,
                'short_description' => 'A quiet park', 'price_range' => $range->value, 'facilities' => '["Parking","Wi-Fi"]',
                'phone' => '9900110088', 'address_line' => '3 Lake Road', 'area' => 'Camp', 'city' => 'Pune', 'district' => 'Pune',
                'state' => 'Maharashtra', 'pincode' => '411001', 'lat' => '18.5204303', 'lng' => '73.8567437', 'is_active' => true,
            ]);
            $this->row('place_weekly_hours', ['place_id' => $place, 'weekday' => 1, 'opens_at' => '09:00:00', 'closes_at' => '18:00:00', 'is_closed' => $index === 1]);
        }
    }
}
