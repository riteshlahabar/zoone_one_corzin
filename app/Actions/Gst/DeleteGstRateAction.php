<?php

declare(strict_types=1);

namespace App\Actions\Gst;

use App\Exceptions\DeleteBlockedException;
use App\Models\GstRate;
use App\Repositories\Contracts\GstRateRepositoryContract;

/** Deletes an unused slab. One still on a product or category is switched off instead. */
final class DeleteGstRateAction
{
    public function __construct(private readonly GstRateRepositoryContract $rates) {}

    /** @throws DeleteBlockedException */
    public function handle(GstRate $rate): void
    {
        $used = $this->rates->usageCount($rate);

        if ($used > 0) {
            throw DeleteBlockedException::because('GST rate', ['products or categories using it' => $used]);
        }

        $rate->delete();
    }
}
