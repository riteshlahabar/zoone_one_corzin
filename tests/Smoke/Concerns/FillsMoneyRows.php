<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Enums\LedgerHoldStatus;
use App\Enums\PayoutStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\WithdrawalStatus;

/** Wallet, settlement and subscription rows in every state. Part of BuildsEveryStatus. */
trait FillsMoneyRows
{
    private function fillMoneyRows(): void
    {
        foreach ([$this->store, $this->provider] as $store) {
            $this->row('seller_bank_accounts', [
                'seller_account_id' => $store->seller_account_id, 'account_holder' => 'Smoke Kitchen LLP', 'account_number' => encrypt('123456789012', false),
                'ifsc' => 'SBIN0001234', 'bank_name' => 'State Bank of India', 'upi_id' => 'kitchen@sbi', 'verified_at' => now(),
            ]);

            foreach (LedgerEntryType::cases() as $index => $type) {
                $this->row('seller_ledger_entries', [
                    'seller_id' => $store->id, 'type' => $type->value, 'direction' => $this->pick(LedgerDirection::cases(), $index)->value,
                    'hold_status' => $this->pick([...LedgerHoldStatus::cases(), null], $index)?->value, 'release_at' => now()->addWeek(),
                    'note' => 'Counted by hand', 'amount' => 900,
                ]);
            }

            foreach (WithdrawalStatus::cases() as $status) {
                $this->row('withdrawal_requests', [
                    'seller_id' => $store->id, 'status' => $status->value, 'amount' => 600, 'reference' => 'UTR998877',
                    'rejection_reason' => 'Bank name mismatch', 'requested_by' => $store->user_id,
                ]);
            }

            foreach (PayoutStatus::cases() as $index => $status) {
                $this->row('payouts', [
                    'seller_id' => $store->id, 'status' => $status->value, 'orders_count' => 2, 'reference' => 'UTR112233', 'gross' => 800,
                    'commission' => 80, 'net' => 720, 'period_start' => now()->subWeeks($index + 2)->toDateString(),
                    'period_end' => now()->subWeeks($index + 1)->toDateString(),
                ]);
            }

            $this->fillSubscriptions((int) $store->id);
        }
    }

    private function fillSubscriptions(int $storeId): void
    {
        $plan = $this->row('subscription_plans', ['name' => 'Monthly '.$storeId, 'description' => 'One month', 'duration_days' => 30, 'price' => 499]);

        foreach ([...SubscriptionStatus::cases(), SubscriptionStatus::Active, SubscriptionStatus::Active] as $index => $status) {
            // The running one, then one that has ended and one that starts later.
            $start = $this->pick([now()->subDay(), now()->subDay(), now()->subDay(), now()->subDay(), now()->subMonths(3), now()->addMonths(2)], $index);
            $this->row('seller_subscriptions', [
                'seller_id' => $storeId, 'subscription_plan_id' => $plan, 'plan_name' => 'Monthly '.$storeId, 'duration_days' => 30,
                'status' => $status->value, 'price' => 499, 'payment_reference' => 'UTR445566', 'decision_note' => 'Checked',
                'gateway' => $this->pick(['razorpay', 'manual', 'offline'], $index),
                'starts_at' => $start, 'ends_at' => $start->copy()->addMonth(),
            ]);
        }
    }
}
