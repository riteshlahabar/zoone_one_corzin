<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Actions\Seller\Data\SellerRegistrationData;
use App\Enums\SellerEvent;
use App\Enums\UserRole;
use App\Exceptions\RegistrationBlockedException;
use App\Models\SellerAccount;
use App\Models\User;
use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use Illuminate\Support\Facades\DB;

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
        private readonly BusinessSettingRepositoryContract $settings,
        private readonly RecordSellerEventAction $history,
    ) {}

    /**
     * Multiple stores (requirement 2): registration opens the seller account
     * only — one login for every store. No business type, category or store
     * is asked or created here; the seller adds stores after KYC approval.
     */
    public function handle(SellerRegistrationData $data): SellerAccount
    {
        // Admin → Business settings can close self-signup. The screen says so;
        // this refuses a submit that raced the switch.
        if (! $this->settings->current()->seller_signup_enabled) {
            throw RegistrationBlockedException::signupClosed();
        }

        return DB::transaction(function () use ($data): SellerAccount {
            $owner = User::query()->create([
                'name' => $data->ownerName,
                'email' => $data->email,
                'phone' => $data->phone,
                // Hashed by the model's 'password' => 'hashed' cast.
                'password' => $data->password,
                // The Seller Panel opens straight away (requirement 2); what
                // the account may do there follows its KYC status.
                'role' => UserRole::Seller->value,
                'is_active' => true,
            ]);

            $account = SellerAccount::query()->create(['user_id' => $owner->id]);

            $this->history->forAccount((int) $account->id, SellerEvent::Registered, $owner);

            return $account->refresh();
        });
    }
}
