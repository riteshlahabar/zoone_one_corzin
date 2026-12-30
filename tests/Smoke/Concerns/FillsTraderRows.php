<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Enums\BusinessType;
use App\Enums\ProduceGrade;
use App\Enums\SellerStatus;
use App\Enums\SupplierType;
use App\Enums\TradeStock;
use App\Models\Category;
use App\Models\User;

/** A market yard trader with its details, products and an enquiry, and one the admin added. Part of BuildsEveryStatus. */
trait FillsTraderRows
{
    private User $traderOwner;

    private function fillTraderRows(): void
    {
        $root = Category::query()->create([
            'business_type' => BusinessType::MarketYard->value, 'name' => 'Market Yard', 'slug' => 'market-yard', 'sort_order' => 5, 'is_active' => true,
        ]);
        $trader = $this->storeIn(SellerStatus::Approved, $root, 'Onion Merchants');
        $this->traderOwner = User::query()->findOrFail($trader->user_id);
        $product = $this->traderRowsOf(['seller_id' => $trader->id]);

        $this->row('enquiries', [
            'customer_id' => $this->customer->id, 'seller_id' => $trader->id, 'trader_product_id' => $product,
            'quantity' => '500 kg', 'grade' => 'Premium', 'place' => 'Pimpri', 'message' => 'Needed by Friday',
        ]);

        $this->traderRowsOf(['place_id' => $this->row('places', [
            'name' => 'Grain Depot', 'category_id' => $root->id, 'phone' => '9900110088', 'address_line' => 'Gala 12', 'area' => 'Gultekdi',
            'city' => 'Pune', 'district' => 'Pune', 'state' => 'Maharashtra', 'pincode' => '411001', 'lat' => '18.5204303', 'lng' => '73.8567437', 'is_active' => true,
        ])]);
    }

    /** @param  array<string, int>  $owner  the store or the place. @return int the last product's id */
    private function traderRowsOf(array $owner): int
    {
        $this->row('trader_details', [
            ...$owner, 'supplier_type' => SupplierType::cases()[0]->value, 'market_name' => 'Pune Market Yard', 'years_in_business' => 8,
            'min_order_quantity' => 500, 'min_order_unit' => 'kg', 'payment_terms' => 'Advance or on delivery',
        ]);
        $this->row('trader_products', [
            ...$owner, 'name' => 'Red Onion', 'grade' => ProduceGrade::Premium->value, 'price_from' => 1200, 'price_to' => 1600,
            'price_unit' => 'quintal', 'stock' => TradeStock::Available->value, 'is_active' => true,
        ]);

        return $this->row('trader_products', [
            ...$owner, 'name' => 'Potato', 'grade' => ProduceGrade::Standard->value, 'stock' => TradeStock::Ask->value, 'is_active' => true,
        ]);
    }
}
