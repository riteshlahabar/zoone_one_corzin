<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\PublishOwnItemAction;
use App\Actions\Catalog\UpsertItemAction;
use App\Actions\Order\Data\OrderLineData;
use App\Actions\Order\Data\OrderTotals;
use App\Actions\Order\MarkOrderPlacedAction;
use App\Enums\DeliveryType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\CommissionSlab;
use App\Models\Item;
use App\Models\Order;
use App\Models\Seller;
use App\Models\User;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\Money;
use App\Support\OrderNumber;

/**
 * An approved store with a published catalog and a customer to buy from it.
 *
 * Orders are built through OrderLineData and MarkOrderPlacedAction, never by
 * forcing columns, so the fixture cannot drift from the snapshot rule it is
 * there to prove.
 */
trait BuildsAnOrder
{
    use BuildsASellerStore;

    private User $customer;

    private User $marketplaceAdmin;

    private Category $category;

    private CommissionSlab $slab;

    private function buildOrderFixture(string $emailPrefix): void
    {
        $this->buildApprovedStore($emailPrefix);

        $this->category = Category::query()->create([
            'super_category_id' => $this->vertical->id,
            'parent_id' => $this->marketplaceCategory->id,
            'name' => 'Biryani',
            'slug' => 'biryani',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->customer = User::query()->create([
            'name' => 'Smoke Customer',
            'email' => "{$emailPrefix}-customer@zooneone.test",
            'password' => 'password',
            'role' => UserRole::Customer,
            'is_active' => true,
        ]);

        $this->marketplaceAdmin = User::query()->create([
            'name' => 'Order Admin',
            'email' => "{$emailPrefix}-order-admin@zooneone.test",
            'password' => 'password',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        // The documented lookup: never CommissionSlab::effectiveOn()->first().
        $this->slab = app(SellerRepositoryContract::class)
            ->effectiveCommissionSlab($this->store);
    }

    private function makePublishedItem(string $name = 'Family pack', string $price = '200'): Item
    {
        $item = app(UpsertItemAction::class)->handle(ItemData::fromArray([
            'seller_id' => $this->store->id,
            'category_id' => $this->category->id,
            'name' => $name,
            'unit_label' => '1 kg',
            'price_rupees' => $price,
        ]));

        return app(PublishOwnItemAction::class)->handle($item, $this->marketplaceAdmin);
    }

    /**
     * An order still at pending_payment, with its lines snapshotted.
     *
     * Totals go through OrderTotals, the same class PlaceOrderAction uses, so
     * the fixture cannot drift from the payout rule either — the seller
     * delivers in v1, so the delivery fee is part of what they are owed.
     *
     * @param  list<array{0: Item, 1: int}>  $lines  item and quantity
     */
    private function makeOrder(array $lines): Order
    {
        $snapshots = array_map(
            fn (array $line): OrderLineData => OrderLineData::fromItem($line[0], $line[1], $this->slab),
            $lines,
        );

        $totals = OrderTotals::fromLines(
            $snapshots,
            Money::fromRupees('30'),
            sellerKeepsFee: true,
        );

        $order = Order::query()->create([
            'order_number' => OrderNumber::generate(),
            'customer_id' => $this->customer->id,
            'seller_id' => $this->store->id,
            'delivery_type' => DeliveryType::Seller->value,
            ...$totals->toAttributes(),
            'delivery_name' => 'Smoke Customer',
            'delivery_phone' => '9900110044',
            'delivery_address_line' => '14 Market Lane',
            'delivery_city' => 'Pune',
            'delivery_pincode' => '411001',
            'delivery_lat' => '18.5210000',
            'delivery_lng' => '73.8570000',
        ]);

        foreach ($snapshots as $snapshot) {
            $order->lines()->create($snapshot->toAttributes());
        }

        return $order->refresh();
    }

    /** The same order after the payment webhook captured it. */
    private function makePlacedOrder(array $lines): Order
    {
        return app(MarkOrderPlacedAction::class)->handle($this->makeOrder($lines));
    }

    /**
     * A second store with its own owner. Every cross-store check needs one,
     * so it is built here rather than in each test — and returned, so a test
     * can hang an item or an order off it.
     */
    private function makeRivalStore(string $emailPrefix): Seller
    {
        $rivalOwner = User::query()->create([
            'name' => 'Rival Seller',
            'email' => "{$emailPrefix}-rival@zooneone.test",
            'password' => 'password',
            'role' => UserRole::Seller,
            'is_active' => true,
        ]);

        return Seller::query()->create([
            'user_id' => $rivalOwner->id,
            'super_category_id' => $this->vertical->id,
            'category_id' => $this->marketplaceCategory->id,
            'store_name' => 'Rival Kitchen',
            'slug' => 'rival-kitchen',
            'phone' => '9900110055',
            'address_line' => '9 Other Road',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'pincode' => '411002',
            'lat' => '18.5300000',
            'lng' => '73.8600000',
            'zone_radius_km' => '5.00',
            'delivery_type' => DeliveryType::Seller->value,
        ]);
    }

    /** A published row in the rival's catalog, for the catalog IDOR checks. */
    private function makeRivalItem(Seller $rival, string $name = 'Rival pack'): Item
    {
        $item = app(UpsertItemAction::class)->handle(ItemData::fromArray([
            'seller_id' => $rival->id,
            'category_id' => $this->category->id,
            'name' => $name,
            'unit_label' => '1 kg',
            'price_rupees' => '150',
        ]));

        return app(PublishOwnItemAction::class)->handle($item, $this->marketplaceAdmin);
    }

    /** An order belonging to the rival store, for the cross-store IDOR check. */
    private function makeRivalOrder(string $emailPrefix): Order
    {
        $rival = $this->makeRivalStore($emailPrefix);

        return Order::query()->create([
            'order_number' => OrderNumber::generate(),
            'customer_id' => $this->customer->id,
            'seller_id' => $rival->id,
            'delivery_type' => DeliveryType::Pickup->value,
            'items_total_paise' => 50000,
            'grand_total_paise' => 50000,
            'commission_total_paise' => 5000,
            'seller_payout_paise' => 45000,
        ]);
    }
}
