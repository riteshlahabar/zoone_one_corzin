<?php

declare(strict_types=1);

namespace App\Places;

use App\Enums\BusinessType;
use App\Models\Category;
use App\Models\Place;
use App\Models\Seller;
use Illuminate\Support\Facades\Route;

/**
 * The customer page of a store or of an admin's place, by business type. A
 * petrol pump and a market yard trader have pages of their own; everything
 * else keeps the store page and the Nearby Places page.
 *
 * Card links ask here, and the old pages redirect here, so a printed QR code
 * or a shared link of such a store opens the right page too.
 */
final class TypePages
{
    /** @var array<string, array{list: string, store: string, listed: string}> route names by business type */
    private const ROUTES = [
        BusinessType::PetrolPump->value => ['list' => 'customer.pumps', 'store' => 'customer.pump', 'listed' => 'customer.pump.listed'],
        BusinessType::MarketYard->value => ['list' => 'customer.traders', 'store' => 'customer.trader', 'listed' => 'customer.trader.listed'],
    ];

    /** The list of every store and place of the type; null for a type without a list of its own. */
    public static function listOf(?BusinessType $type): ?string
    {
        return self::own($type, 'list');
    }

    /**
     * What a category without items or services to list opens instead: the list
     * of its type, or for Lodging the stores page with that category chosen (a
     * subcategory's is its marketplace category); null for a category that
     * holds items or services.
     */
    public static function insteadOfItems(Category $category): ?string
    {
        $type = $category->businessType();

        return self::listOf($type) ?? ($type === BusinessType::Lodging ? route('customer.stores', [
            'in' => $type->shownAs()->value, 'cat' => ($category->parent ?? $category)->slug,
        ]) : null);
    }

    /** The type's own page of a store; null for a type without one. */
    public static function ownPageOf(Seller $store): ?string
    {
        return self::own($store->businessType(), 'store', (int) $store->id);
    }

    /** The type's own page of a place the admin added; null for a type without one. */
    public static function ownPageOfPlace(Place $place): ?string
    {
        return self::own($place->category?->businessType(), 'listed', (int) $place->id);
    }

    /** Where "Visit store" goes. */
    public static function ofStore(Seller $store): string
    {
        return self::ownPageOf($store) ?? route('customer.store', ['id' => $store->id]);
    }

    /** Where a store's card in Nearby Places goes. */
    public static function ofStoreNearby(Seller $store): string
    {
        return self::ownPageOf($store) ?? route('customer.place', ['id' => $store->id]);
    }

    /** Where a card of the mixed nearby list goes. */
    public static function ofEntry(NearbyEntry $entry): string
    {
        return self::own($entry->type, $entry->isStore ? 'store' : 'listed', $entry->id)
            ?? route($entry->isStore ? 'customer.place' : 'customer.place.listed', ['id' => $entry->id]);
    }

    private static function own(?BusinessType $type, string $page, ?int $id = null): ?string
    {
        $name = self::ROUTES[$type?->value][$page] ?? null;

        return $name === null || ! Route::has($name) ? null : route($name, $id === null ? [] : ['id' => $id]);
    }
}
