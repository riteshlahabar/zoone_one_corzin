<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Actions\Pincode\AddSellerPincodeAction;
use App\Actions\Seller\Data\SalesCoverageData;
use App\Enums\CoverageLevel;
use App\Exceptions\CoverageRejectedException;
use App\Models\PincodeCentroid;
use App\Models\Seller;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Support\IndianStates;
use Illuminate\Support\Facades\DB;

/**
 * A store replacing its sales coverage: all India, states, cities, pincodes.
 *
 * Every pick is checked here, not only on the screen. A state must be one of
 * the 36 in IndianStates, whether or not the pincode master has pincodes of it
 * yet. A city must be in the master: its name is typed freely everywhere else,
 * so one the master does not hold would match no customer. A single
 * pincode that comes with its city and state is added to the master, because
 * sellers may sell to a pincode we did not know. The shop's own pincode is
 * always covered by the lookup itself, so it is never stored as a row.
 * While all India is on, the areas are ignored: only all India is saved.
 * A pickup-only store has no areas to choose, so it is refused and what it
 * saved while it delivered stays for when it delivers again.
 *
 * It takes effect on the storefront only while the store trades (approved,
 * KYC verified, plan running): the lookup reads Seller::trading().
 */
final class SaveSalesCoverageAction
{
    public function __construct(
        private readonly PincodeRepositoryContract $pincodes,
        private readonly AddSellerPincodeAction $addSellerPincode,
    ) {}

    /** @throws CoverageRejectedException */
    public function handle(Seller $seller, SalesCoverageData $data): void
    {
        if ($seller->isPickupOnly()) {
            throw CoverageRejectedException::pickupOnly();
        }

        DB::transaction(function () use ($seller, $data): void {
            $rows = $data->allIndia ? [] : [...$this->stateRows($data), ...$this->cityRows($data), ...$this->pincodeRows($data)];

            $seller->forceFill(['covers_all_india' => $data->allIndia])->save();
            $seller->coverages()->delete();

            foreach ($rows as $row) {
                $seller->coverages()->create($row);
            }
        });
    }

    /** @return list<array<string, ?string>> */
    private function stateRows(SalesCoverageData $data): array
    {
        $rows = [];

        foreach ($data->states as $state) {
            if (! in_array($state, IndianStates::ALL, true)) {
                throw CoverageRejectedException::unknownState($state);
            }

            $rows[] = ['level' => CoverageLevel::State->value, 'state' => $state, 'city' => null, 'pincode' => null];
        }

        return $rows;
    }

    /** @return list<array<string, ?string>> */
    private function cityRows(SalesCoverageData $data): array
    {
        $rows = [];

        foreach ($data->cities as ['state' => $state, 'city' => $city]) {
            if (! $this->pincodes->cityExists($state, $city)) {
                throw CoverageRejectedException::unknownCity($city, $state);
            }

            $rows[] = ['level' => CoverageLevel::City->value, 'state' => $state, 'city' => $city, 'pincode' => null];
        }

        return $rows;
    }

    /** @return list<array<string, ?string>> */
    private function pincodeRows(SalesCoverageData $data): array
    {
        $rows = [];

        foreach ($data->pincodes as $pincode) {
            $row = $this->pincodes->centroid($pincode) ?? $this->addPincode($pincode, $data->newPlaces[$pincode] ?? null);

            $rows[] = [
                'level' => CoverageLevel::Pincode->value,
                'state' => $row->state,
                'city' => $row->city,
                'pincode' => $row->pincode,
            ];
        }

        return $rows;
    }

    /** @param  array{city: string, state: string}|null  $place */
    private function addPincode(string $pincode, ?array $place): PincodeCentroid
    {
        if ($place === null) {
            throw CoverageRejectedException::unknownPincode($pincode);
        }

        return $this->addSellerPincode->handle($pincode, $place['city'], $place['state']);
    }
}
