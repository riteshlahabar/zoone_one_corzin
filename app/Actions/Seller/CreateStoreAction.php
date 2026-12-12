<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Actions\Seller\Data\StoreData;
use App\Enums\SellerEvent;
use App\Enums\SellerStatus;
use App\Exceptions\RegistrationBlockedException;
use App\Models\Category;
use App\Models\Seller;
use App\Models\SellerAccount;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Support\IndianStates;
use App\Support\IstDate;
use App\Support\KycRequirement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Add Store (multiple stores, requirements 3 and 5).
 *
 * Only an account whose common KYC is approved may add a store — checked here,
 * so no URL or request can skip it. The store gets its own business type
 * (from its marketplace categories, all of one type), name, address and
 * contact, and starts approved but unpublished: the seller adds listings and
 * publishes it when ready (requirement 9). No KYC, bank or GSTIN is asked.
 *
 * Its URL slug is made from the name; when taken, the store's own id is
 * added (decision #70). The seller never types it.
 */
final class CreateStoreAction
{
    public const FIELD_CATEGORY = 1;

    public const FIELD_PINCODE = 2;

    public function __construct(
        private readonly PincodeRepositoryContract $pincodes,
        private readonly KycRequirement $kyc,
        private readonly RecordSellerEventAction $history,
    ) {}

    public function handle(SellerAccount $account, StoreData $data): Seller
    {
        if (! $account->isApproved() || ! $this->kyc->isMet($account)) {
            throw new InvalidArgumentException('Complete your KYC verification to create a store.');
        }

        $categoryIds = array_values(array_unique([$data->categoryId, ...$data->extraCategoryIds]));
        $live = Category::query()->roots()->active()->where('business_type', $data->businessType->value)
            ->whereKey($categoryIds)->count();

        if ($live !== count($categoryIds)) {
            throw new InvalidArgumentException(
                'Choose active marketplace categories of the '.strtolower($data->businessType->label()).' business type only.',
                self::FIELD_CATEGORY,
            );
        }

        $centroid = $this->pincodes->centroid($data->pincode);

        if ($centroid === null) {
            throw new InvalidArgumentException(RegistrationBlockedException::pincodeNotMapped($data->pincode)->getMessage(), self::FIELD_PINCODE);
        }

        $pincodeState = IndianStates::canonical((string) $centroid->state);

        if ($pincodeState !== null && $pincodeState !== IndianStates::canonical($data->state)) {
            throw new InvalidArgumentException(RegistrationBlockedException::pincodeOutsideState($data->pincode, $pincodeState)->getMessage(), self::FIELD_PINCODE);
        }

        return DB::transaction(function () use ($account, $data, $centroid, $categoryIds): Seller {
            $base = Str::slug($data->storeName) ?: 'store';
            $taken = Seller::query()->where('slug', $base)->exists();

            $store = Seller::query()->create([
                'user_id' => $account->user_id,
                'seller_account_id' => $account->id,
                'category_id' => $data->categoryId,
                'store_name' => $data->storeName,
                // A placeholder while the id is not known yet; replaced below.
                'slug' => $taken ? $base.'-'.Str::lower(Str::random(8)) : $base,
                'phone' => $data->phone,
                'email' => $data->email,
                'fssai' => $data->fssai,
                'address_line' => $data->addressLine,
                'address_line_2' => $data->addressLine2,
                'landmark' => $data->landmark,
                'city' => $data->city,
                'state' => $data->state,
                'pincode' => $centroid->pincode,
                'lat' => $centroid->lat,
                'lng' => $centroid->lng,
                'delivery_type' => $data->deliveryType->value,
            ]);

            // The account's KYC is already approved: the store may run at once,
            // and stays unpublished until the seller publishes it.
            $store->forceFill([
                'slug' => $taken ? $base.'-'.$store->id : $base,
                'status' => SellerStatus::Approved->value,
                'approved_at' => IstDate::now(),
                'last_active_at' => IstDate::now(),
                'is_published' => false,
            ])->save();

            $store->extraCategories()->sync(array_values(array_diff($categoryIds, [$data->categoryId])));

            $this->history->handle((int) $store->id, SellerEvent::StoreCreated, $account->owner, meta: [
                'business_type' => $data->businessType->label(),
            ]);

            return $store->refresh();
        });
    }
}
