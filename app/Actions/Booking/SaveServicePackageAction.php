<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Booking\Data\ServicePackageData;
use App\Enums\ItemKind;
use App\Exceptions\BookingBlockedException;
use App\Models\Item;
use Illuminate\Support\Str;

/**
 * Creates or edits one package under a seller's own service.
 *
 * A package is a child items row moderated with its parent: it copies the
 * parent's seller, category and status, and the storefront checks only the
 * parent's status. The seller cannot reach another store's service because
 * the caller passes a service already scoped to them.
 */
final class SaveServicePackageAction
{
    public const MAX_DURATION_MINUTES = 24 * 60;

    public function handle(Item $service, ServicePackageData $data, ?Item $package = null): Item
    {
        // A product's children are its variations, which ZooneOne approves.
        if ($service->kind !== ItemKind::Service) {
            throw new BookingBlockedException('Only a service has packages.', 'service');
        }

        if ($service->parent_item_id !== null) {
            throw new BookingBlockedException('A package cannot hold packages of its own.', 'service');
        }

        if ($package !== null && (int) $package->parent_item_id !== (int) $service->id) {
            throw new BookingBlockedException('That package belongs to another service.', 'package');
        }

        $this->validate($data, $service->isQuotationOnly());

        $attributes = [
            'seller_id' => $service->seller_id,
            'category_id' => $service->category_id,
            'parent_item_id' => $service->id,
            'kind' => ItemKind::Service->value,
            'name' => $data->name,
            'slug' => Str::slug($service->slug.'-'.$data->name).'-'.Str::lower(Str::random(4)),
            'unit_label' => 'package',
            'description' => $data->description,
            'price_paise' => $data->price->toPaise(),
            'compare_at_price_paise' => $data->compareAt?->toPaise(),
            'duration_min_minutes' => $data->durationMin,
            'duration_max_minutes' => $data->durationMax,
            'is_in_stock' => $data->isInStock,
        ];

        if ($package === null) {
            $package = new Item($attributes);
        } else {
            unset($attributes['slug']);
            $package->fill($attributes);
        }

        $package->forceFill(['status' => $service->status])->save();

        return $package->refresh();
    }

    /** A quotation service's packages carry no price: the provider quotes per booking. */
    private function validate(ServicePackageData $data, bool $quotation = false): void
    {
        if ($data->name === '') {
            throw new BookingBlockedException('Enter a package name.', 'name');
        }

        if ($data->price->toPaise() <= 0 && ! $quotation) {
            throw new BookingBlockedException('Enter a price above zero.', 'price_rupees');
        }

        if ($data->compareAt !== null && $data->compareAt->toPaise() <= $data->price->toPaise()) {
            throw new BookingBlockedException('The original price must be higher than the price.', 'compare_at_rupees');
        }

        if ($data->durationMin < 15) {
            throw new BookingBlockedException('Shortest time must be at least 15 minutes.', 'duration_min_minutes');
        }

        if ($data->durationMax < $data->durationMin || $data->durationMax > self::MAX_DURATION_MINUTES) {
            throw new BookingBlockedException('Longest time must be between the shortest time and 24 hours.', 'duration_max_minutes');
        }
    }
}
