<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Actions\Wallet\PostLedgerAdjustmentAction;
use App\Actions\Wallet\SaveBankAccountAction;
use App\Actions\Wallet\VerifyBankAccountAction;
use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Models\Order;
use App\Models\SellerBankAccount;
use App\Support\Money;

/**
 * Wallet fixtures over the order fixture: delivered COD and online orders,
 * bank details, and a credit to give a store something to withdraw. Every
 * write goes through the real Actions.
 */
trait BuildsAWallet
{
    use DrivesCustomerOrders;

    private function deliveredCodOrder(string $price = '200'): Order
    {
        $order = $this->makePlacedOrder([[$this->makePublishedItem('COD pack '.uniqid(), $price), 1]]);
        $this->walkToDelivered($order);

        return $order->refresh();
    }

    /** An order whose money a real gateway captured, so ZooneOne holds it. */
    private function deliveredOnlineOrder(string $price = '200'): Order
    {
        $order = $this->paidOnline($this->makePlacedOrder([[$this->makePublishedItem('Online pack '.uniqid(), $price), 1]]));
        $this->walkToDelivered($order);

        return $order->refresh();
    }

    private function saveBank(bool $verified = true): SellerBankAccount
    {
        $account = app(SaveBankAccountAction::class)->handle($this->store, [
            'account_holder' => 'Smoke Kitchen LLP',
            'account_number' => '123456789012',
            'ifsc' => 'SBIN0001234',
            'bank_name' => 'State Bank of India',
            'upi_id' => null,
        ]);

        return $verified ? app(VerifyBankAccountAction::class)->handle($account, $this->marketplaceAdmin) : $account;
    }

    private function creditWallet(int $paise): void
    {
        app(PostLedgerAdjustmentAction::class)->handle(
            $this->store,
            LedgerEntryType::Adjustment,
            LedgerDirection::Credit,
            Money::fromPaise($paise),
            'Smoke credit',
            $this->marketplaceAdmin,
        );
    }
}
