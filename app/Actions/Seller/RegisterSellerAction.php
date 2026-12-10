<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Actions\Seller\Data\SellerRegistrationData;
use App\Enums\SellerEvent;
use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Exceptions\RegistrationBlockedException;
use App\Models\Category;
use App\Models\Seller;
use App\Models\SuperCategory;
use App\Models\User;
use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Support\IndianStates;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Someone opening a store: the owner's account and the store row, together.
 *
 * The account is created with UserRole::Seller and the store at
 * SellerStatus::Pending, and that pairing is the whole design. The role says
 * which panel the account belongs to; the status says whether it may trade.
 * EnsureSellerRole is what lets a pending store reach /seller/status and
 * /seller/kyc — the two screens it is here to use — while EnsureSellerApproved
 * keeps it out of everything else. Creating the user as a Customer instead
 * would lock the owner out of the KYC screen that is how approval is earned.
 *
 * ApproveSellerAction sets that same role again when an admin approves. That
 * is left alone rather than trimmed: it is the only thing promoting a store
 * created any other way, and setting a role to what it already is costs
 * nothing.
 *
 * Both rows or neither — a user with no store would reach the panel and find
 * CurrentStore empty, which every screen reads as "no store yet" and none can
 * fix.
 */
final class RegisterSellerAction
{
    public function __construct(
        private readonly PincodeRepositoryContract $pincodes,
        private readonly BusinessSettingRepositoryContract $settings,
        private readonly RecordSellerEventAction $history,
    ) {}

    /** @throws RegistrationBlockedException */
    public function handle(SellerRegistrationData $data): Seller
    {
        // Admin → Business settings can close self-signup. The screen says so;
        // this refuses a submit that raced the switch.
        if (! $this->settings->current()->seller_signup_enabled) {
            throw RegistrationBlockedException::signupClosed();
        }

        $vertical = SuperCategory::query()
            ->active()
            ->whereNotNull('type')
            ->find($data->superCategoryId);

        // Checked here and not only on the screen: the select was rendered
        // before the submit, and a vertical can be deactivated in between.
        if ($vertical === null) {
            throw RegistrationBlockedException::verticalUnavailable();
        }

        // The business category must sit in the chosen super-category and be live.
        $categoryOk = $data->categoryId === null || Category::query()
            ->inVertical($vertical->id)
            ->active()
            ->whereKey($data->categoryId)
            ->exists();

        if (! $categoryOk) {
            throw RegistrationBlockedException::categoryUnavailable();
        }

        $centroid = $this->pincodes->centroid($data->pincode);

        if ($centroid === null) {
            throw RegistrationBlockedException::pincodeNotMapped($data->pincode);
        }

        // The chosen state must be the pincode's state, or customers there
        // would find a store whose address names somewhere else.
        $pincodeState = IndianStates::canonical((string) $centroid->state);

        if ($data->state !== '' && $pincodeState !== null && $pincodeState !== IndianStates::canonical($data->state)) {
            throw RegistrationBlockedException::pincodeOutsideState($data->pincode, $pincodeState);
        }

        return DB::transaction(function () use ($data, $vertical, $centroid): Seller {
            $owner = User::query()->create([
                'name' => $data->ownerName,
                'email' => $data->email,
                'phone' => $data->phone,
                // Hashed by the model's 'password' => 'hashed' cast.
                'password' => $data->password,
                'role' => UserRole::Seller->value,
                'is_active' => true,
            ]);

            $seller = Seller::query()->create([
                'user_id' => $owner->id,
                'super_category_id' => $vertical->id,
                'store_name' => $data->storeName,
                'slug' => $this->uniqueSlug($data->storeName),
                'phone' => $data->phone,
                'email' => $data->email,
                'address_line' => $data->addressLine,
                'address_line_2' => $data->addressLine2,
                'landmark' => $data->landmark,
                // Typed by the owner; the centroid's only when left blank.
                'city' => $data->city !== '' ? $data->city : $centroid->city,
                'state' => $data->state !== '' ? $data->state : ($pincodeState ?? $centroid->state),
                'pincode' => $centroid->pincode,
                'lat' => $centroid->lat,
                'lng' => $centroid->lng,
            ]);

            // The column default and the model's $attributes both say pending;
            // asserted rather than set, so a change to either is caught here
            // instead of letting an unapproved store trade.
            if ($seller->status !== SellerStatus::Pending) {
                throw RegistrationBlockedException::storeNotPending($seller->status->value);
            }

            if ($data->categoryId !== null) {
                $seller->categories()->attach($data->categoryId);
            }

            $this->history->handle((int) $seller->id, SellerEvent::Registered, $owner);

            return $seller;
        });
    }

    /**
     * `sellers.slug` is unique and two honest stores share a name often
     * enough — "Sharma Dairy" is not a rare sign. The suffix is the shorter
     * surprise: a second store gets sharma-dairy-2 rather than a failed
     * registration it cannot do anything about.
     */
    private function uniqueSlug(string $storeName): string
    {
        $base = Str::slug($storeName);
        $base = $base !== '' ? $base : 'store';
        $slug = $base;
        $suffix = 1;

        while (Seller::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.(++$suffix);
        }

        return $slug;
    }
}
