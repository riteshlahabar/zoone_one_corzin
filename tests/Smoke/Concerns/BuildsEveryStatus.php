<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Enums\BusinessType;
use App\Enums\DeliveryType;
use App\Enums\ItemKind;
use App\Enums\ItemStatus;
use App\Enums\RevenueModel;
use App\Enums\SellerDocumentType;
use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Models\Address;
use App\Models\Category;
use App\Models\Item;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * A marketplace in which every status, type and reason is on at least one
 * row, for the test that looks for machine text on screens. The stores, items
 * and basket go through the real Actions; the rest are plain rows, because a
 * screen must read well whatever state a row reached.
 */
trait BuildsEveryStatus
{
    use BuildsACustomerBasket, FillsBookingRows, FillsCatalogRows, FillsLodgingRows, FillsMoneyRows, FillsOrderRows, FillsSellerRows, FillsTableBookingRows, FillsTraderRows;

    private Item $item;

    private Address $home;

    private Seller $provider;

    private User $providerOwner;

    private Item $service;

    private Item $package;

    private function buildEveryStatus(): void
    {
        $this->buildBasketFixture('every-status');
        $this->customer->forceFill(['phone' => '9900110044'])->save();
        $this->home = $this->makeAddress();
        $this->item = $this->makePublishedItem('Basmati rice', '349');
        $this->buildProvider();

        $this->fillCatalogRows();
        $this->fillOrderRows();
        $this->fillBookingRows();
        $this->fillMoneyRows();
        $this->fillSellerRows();
        $this->fillTableBookingRows();
        $this->fillLodgingRows();
        $this->fillTraderRows();

        $this->addToBasket($this->item, 2);
    }

    /** A Services store of its own owner, with a service and one package. */
    private function buildProvider(): void
    {
        $root = Category::query()->create([
            'business_type' => BusinessType::Service->value, 'name' => 'Home services', 'slug' => 'home-services',
            'sort_order' => 2, 'is_active' => true,
        ]);
        $sub = Category::query()->create(['parent_id' => $root->id, 'name' => 'Cleaning', 'slug' => 'cleaning', 'sort_order' => 1, 'is_active' => true]);

        $this->provider = $this->storeIn(SellerStatus::Approved, $root, 'Asha Cleaning');
        $this->providerOwner = User::query()->findOrFail($this->provider->user_id);
        $this->openAllDay($this->provider);

        $this->service = $this->rowItem($this->provider, $sub, 'Deep home cleaning', ['kind' => ItemKind::Service->value, 'visit_fee' => 49]);
        $this->package = $this->rowItem($this->provider, $sub, 'Basic', ['kind' => ItemKind::Service->value, 'parent_item_id' => $this->service->id]);

        foreach (range(1, 7) as $weekday) {
            $this->row('provider_slots', ['seller_id' => $this->provider->id, 'weekday' => $weekday, 'starts_at' => '10:00:00']);
        }
    }

    private function storeIn(SellerStatus $status, Category $root, string $name, array $extra = []): Seller
    {
        $slug = str($name)->slug()->value();
        $owner = User::query()->create([
            'name' => $name.' owner', 'email' => $slug.'@zooneone.test', 'password' => 'password',
            'role' => UserRole::Seller, 'is_active' => true,
        ]);
        $store = Seller::query()->create([
            'user_id' => $owner->id, 'category_id' => $root->id, 'store_name' => $name, 'slug' => $slug,
            'phone' => '9900110077', 'address_line' => '7 Test Road', 'city' => 'Pune', 'state' => 'Maharashtra',
            'pincode' => '411001', 'lat' => '18.5204303', 'lng' => '73.8567437', 'zone_radius_km' => '5.00',
            'delivery_type' => DeliveryType::Both->value,
        ]);
        $trades = $status === SellerStatus::Approved;
        $store->forceFill([
            'status' => $status->value, 'status_reason' => 'Checked by phone', 'is_published' => $trades,
            'status_changed_at' => now(), 'approved_at' => $trades ? now() : null,
            'revenue_model' => RevenueModel::CommissionOnly->value, ...$extra,
        ])->save();
        DB::table('seller_accounts')->where('id', $store->seller_account_id)
            ->update(['status' => $status->value, 'status_reason' => 'Checked by phone', 'approved_at' => $trades ? now() : null]);

        if ($trades) {
            $this->giveVerifiedKyc($store);
        }

        return $store->refresh();
    }

    /** @param  array<string, mixed>  $extra */
    private function rowItem(Seller $store, Category $category, string $name, array $extra = []): Item
    {
        return Item::query()->findOrFail($this->row('items', [
            'seller_id' => $store->id, 'category_id' => $category->id, 'name' => $name,
            'slug' => str($name)->slug()->value().'-'.uniqid(), 'unit_label' => '1 kg', 'selling_price' => 499,
            'original_price' => 599, 'status' => ItemStatus::Published->value, 'stock_qty' => 12,
            'duration_min_minutes' => 60, 'duration_max_minutes' => 90, ...$extra,
        ]));
    }

    private function row(string $table, array $values, bool $stamped = true): int
    {
        return (int) DB::table($table)->insertGetId($values + ($stamped ? ['created_at' => now(), 'updated_at' => now()] : []));
    }

    /** @template T  @param  list<T>  $values  @return T */
    private function pick(array $values, int $index): mixed
    {
        return $values[$index % count($values)];
    }

    /** One KYC paper of each type, waiting, verified and rejected in turn. */
    private function papersFor(Seller $store): void
    {
        foreach (SellerDocumentType::cases() as $index => $type) {
            DB::table('seller_documents')->where('seller_account_id', $store->seller_account_id)->where('type', $type->value)->delete();
            $this->row('seller_documents', [
                'seller_account_id' => $store->seller_account_id, 'type' => $type->value,
                'seller_id' => $type === SellerDocumentType::FssaiLicence ? $store->id : null,
                'original_name' => 'paper-'.$index.'.pdf', 'path' => 'kyc/paper-'.$index.'.pdf', 'mime' => 'application/pdf', 'size_bytes' => 1024,
                'verified_at' => $index % 3 === 1 ? now() : null, 'rejected_at' => $index % 3 === 2 ? now() : null,
                'rejection_reason' => $index % 3 === 2 ? 'The photo is blurred' : null,
            ]);
        }
    }
}
