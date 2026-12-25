<?php

declare(strict_types=1);

namespace Modules\Seller\Store\Livewire\Concerns;

use App\Enums\ItemKind;
use App\Livewire\Crud\Config\Field;
use App\Models\Seller;
use App\Support\SellerItemKinds;

/**
 * "How does the customer get the order?" for a Product or Food store. A
 * service or a room is booked, not delivered, so a Service or Lodging store is
 * never asked and whatever it has stored stays.
 */
trait ChoosesFulfilment
{
    private function takesOrders(): bool
    {
        return SellerItemKinds::allows($this->store(), ItemKind::Product);
    }

    /** @return list<Field> */
    private function fulfilmentFields(): array
    {
        return [
            Field::checkbox('offers_delivery', 'Home delivery')->width(6)
                ->hint('You deliver to the customer.'),
            Field::checkbox('offers_pickup', 'Pickup')->width(6)
                ->hint('The customer collects from your shop.'),
        ];
    }

    /** @return array{offers_delivery: bool, offers_pickup: bool} */
    private function fulfilmentValues(Seller $store): array
    {
        return [
            'offers_delivery' => $store->delivery_type->allowsDelivery(),
            'offers_pickup' => $store->delivery_type->allowsPickup(),
        ];
    }

    /** @return array<string, list<string>> */
    private function fulfilmentRules(): array
    {
        return [
            'form.offers_delivery' => ['boolean'],
            // Both off would leave a store with no way to hand over an order.
            'form.offers_pickup' => ['boolean', 'accepted_if:form.offers_delivery,false'],
        ];
    }

    /** @return array<string, string> */
    private function fulfilmentMessages(): array
    {
        return [
            'form.offers_pickup.accepted_if' => 'Turn on home delivery, pickup or both — customers need a way to get their order.',
        ];
    }
}
