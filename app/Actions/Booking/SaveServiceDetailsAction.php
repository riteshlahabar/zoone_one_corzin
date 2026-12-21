<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Booking\Data\ServiceDetailsData;
use App\Actions\Booking\Data\ServicePackageData;
use App\Enums\ItemKind;
use App\Exceptions\BookingBlockedException;
use App\Models\Item;

/**
 * Writes a service's duration, original price, places and visit fee. A new
 * service with no packages gets a "Standard" one from the same price and
 * duration, because only a service with a package can be booked.
 */
final class SaveServiceDetailsAction
{
    public function __construct(
        private readonly SaveServiceOptionsAction $options,
        private readonly SaveServicePackageAction $packages,
    ) {}

    public function handle(Item $service, ServiceDetailsData $data): Item
    {
        if ($service->kind !== ItemKind::Service) {
            throw new BookingBlockedException('Only a service has these details.', 'service');
        }

        if ($service->parent_item_id !== null) {
            throw new BookingBlockedException('A package is edited from its service.', 'service');
        }

        $this->validate($service, $data);

        $service->fill([
            'compare_at_price_paise' => $data->compareAt?->toPaise(),
            'duration_min_minutes' => $data->durationMin,
            'duration_max_minutes' => $data->durationMax,
            'price_type' => $data->priceType,
        ])->save();

        $service = $this->options->handle($service, $data->atCustomer, $data->atProvider, $data->visitFeeRupees, $data->online);

        if (! $service->packages()->exists()) {
            $this->packages->handle($service, new ServicePackageData(
                name: 'Standard',
                description: null,
                price: $service->price(),
                compareAt: $data->compareAt,
                durationMin: $data->durationMin,
                durationMax: $data->durationMax,
                isInStock: true,
            ));
        }

        return $service->refresh();
    }

    private function validate(Item $service, ServiceDetailsData $data): void
    {
        if ($data->durationMin < 15) {
            throw new BookingBlockedException('Shortest time must be at least 15 minutes.', 'duration_min_minutes');
        }

        if ($data->durationMax < $data->durationMin) {
            throw new BookingBlockedException('Longest time cannot be shorter than the shortest time.', 'duration_max_minutes');
        }

        if ($data->durationMax > SaveServicePackageAction::MAX_DURATION_MINUTES) {
            throw new BookingBlockedException('Longest time cannot exceed 24 hours.', 'duration_max_minutes');
        }

        if ($data->compareAt !== null && $data->compareAt->toPaise() <= (int) $service->price_paise) {
            throw new BookingBlockedException('The original price must be higher than the price.', 'compare_at_rupees');
        }
    }
}
