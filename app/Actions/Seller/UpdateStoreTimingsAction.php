<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Actions\Seller\Data\StoreTimingsData;
use App\Models\Seller;
use App\Models\SellerWeeklyHour;
use Illuminate\Support\Facades\DB;

/** A seller setting its own weekly trading hours and minimum order. */
final class UpdateStoreTimingsAction
{
    public function handle(Seller $seller, StoreTimingsData $data): Seller
    {
        DB::transaction(function () use ($seller, $data): void {
            foreach ($data->days as $weekday => $day) {
                SellerWeeklyHour::query()->updateOrCreate(
                    ['seller_id' => $seller->getKey(), 'weekday' => $weekday],
                    $day,
                );
            }

            $seller->update(['min_order_paise' => $data->minOrder?->toPaise()]);
        });

        return $seller->refresh();
    }
}
