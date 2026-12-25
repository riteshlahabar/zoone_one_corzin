<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\BusinessType;
use App\Enums\ItemKind;
use App\Enums\ItemStatus;
use App\Models\BusinessSetting;
use App\Models\Item;
use App\Models\Seller;
use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use App\Repositories\Contracts\LodgingRoomRepositoryContract;
use App\Repositories\Contracts\ProductApprovalRepositoryContract;

/**
 * Requirements 10–11: how many eligible listings a store has against the
 * admin's minimum to publish it. One common minimum for every business type.
 *
 * Counted: the store's own complete listings of its business type — products
 * and food items, or services — one per listing (a product with variations
 * counts once); of a lodge, its open rooms of active room types. Not counted:
 * deleted rows (deletion is permanent), incomplete drafts, products ZooneOne has
 * not approved yet, listings it withdrew, and anything of another store.
 * Unavailable or out-of-stock listings do count (answer 3).
 */
final class StoreListingCount
{
    public function __construct(
        private readonly BusinessSettingRepositoryContract $settings,
        private readonly ProductApprovalRepositoryContract $approvals,
        private readonly LodgingRoomRepositoryContract $rooms,
    ) {}

    public function required(): int
    {
        // A settings row cached before the column existed reads null: the default applies.
        return max(0, (int) ($this->settings->current()->min_listings_to_publish
            ?? BusinessSetting::DEFAULTS['min_listings_to_publish']));
    }

    public function current(Seller $store): int
    {
        $kind = $this->kindOf($store);

        // A lodge's rooms are not items.
        if ($kind === null) {
            return $this->rooms->offeredCount((int) $store->id);
        }

        return Item::query()
            ->where('seller_id', $store->id)
            ->whereNull('parent_item_id')
            ->where('kind', $kind->value)
            ->where('status', ItemStatus::Published->value)
            ->where('is_stock_blocked', false)
            ->count();
    }

    public function remaining(Seller $store): int
    {
        return max(0, $this->required() - $this->current($store));
    }

    /** " 2 products are waiting for ZooneOne's approval.", or nothing: why listings already added do not count yet. */
    public function waitingNote(Seller $store): string
    {
        $waiting = $this->approvals->newCountForSeller((int) $store->id);

        return $waiting === 0 ? '' : " {$waiting} ".$this->noun($store, $waiting).($waiting === 1 ? ' is' : ' are')." waiting for ZooneOne's approval and will count once approved.";
    }

    /** "products", "dishes", "services" or "rooms", for the messages. */
    public function noun(Seller $store, int $count = 2): string
    {
        return match ($store->businessType()) {
            BusinessType::Food => $count === 1 ? 'dish' : 'dishes',
            BusinessType::Service => $count === 1 ? 'service' : 'services',
            BusinessType::Lodging => $count === 1 ? 'room' : 'rooms',
            default => $count === 1 ? 'product' : 'products',
        };
    }

    public function kindOf(Seller $store): ?ItemKind
    {
        return ($store->businessType() ?? BusinessType::Product)->itemKind();
    }
}
