<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Actions\Seller\Data\SellerZoneData;
use App\Enums\SellerEvent;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** The admin changing a store's location and trading settings. */
final class UpdateSellerZoneAction
{
    public function __construct(private readonly RecordSellerEventAction $history) {}

    public function handle(Seller $seller, SellerZoneData $data, User $by): Seller
    {
        return DB::transaction(function () use ($seller, $data, $by): Seller {
            $seller->fill($data->toAttributes());
            $changes = $this->changes($seller);

            $seller->save();

            // A save that changed nothing is not an event worth a row.
            if ($changes !== []) {
                $this->history->handle((int) $seller->id, SellerEvent::ZoneUpdated, $by, meta: $changes);
            }

            return $seller->refresh();
        });
    }

    /** @return array<string, array{old: mixed, new: mixed}> */
    private function changes(Seller $seller): array
    {
        $changes = [];

        foreach (array_keys($seller->getDirty()) as $key) {
            $changes[$key] = [
                'old' => $this->plain($seller->getOriginal($key)),
                'new' => $this->plain($seller->getAttribute($key)),
            ];
        }

        return $changes;
    }

    private function plain(mixed $value): mixed
    {
        return $value instanceof \BackedEnum ? $value->value : $value;
    }
}
