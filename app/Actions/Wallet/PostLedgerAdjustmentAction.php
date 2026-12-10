<?php

declare(strict_types=1);

namespace App\Actions\Wallet;

use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Enums\UserRole;
use App\Exceptions\WalletException;
use App\Models\Seller;
use App\Models\SellerLedgerEntry;
use App\Models\User;
use App\Support\Money;

/**
 * An admin correcting a store's wallet by hand — typically a credit when the
 * store hands over the COD commission it owes, or a refund for a return.
 * Always with a note, because the store will read it on its ledger.
 */
final class PostLedgerAdjustmentAction
{
    public function __construct(private readonly PostLedgerEntryAction $post) {}

    /** @throws WalletException */
    public function handle(
        Seller $seller,
        LedgerEntryType $type,
        LedgerDirection $direction,
        Money $amount,
        string $note,
        User $by,
    ): SellerLedgerEntry {
        if ($by->role !== UserRole::Admin) {
            throw WalletException::notAnAdministrator();
        }

        if (! array_key_exists($type->value, LedgerEntryType::manualOptions())) {
            throw WalletException::automaticTypeOnly();
        }

        if (! $amount->greaterThan(Money::zero())) {
            throw WalletException::invalidAmount();
        }

        if (trim($note) === '') {
            throw WalletException::noteRequired();
        }

        return $this->post->handle(
            sellerId: (int) $seller->id,
            type: $type,
            direction: $direction,
            amountPaise: $amount->toPaise(),
            note: trim($note),
            createdBy: (int) $by->id,
        );
    }
}
