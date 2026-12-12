<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Consolidated requirements 6.2: how ZooneOne earns from one store.
 * Stores of the same seller may use different models (6.3).
 */
enum RevenueModel: string
{
    case SubscriptionOnly = 'subscription_only';
    case CommissionOnly = 'commission_only';
    case SubscriptionCommission = 'subscription_commission';

    public function label(): string
    {
        return match ($this) {
            self::SubscriptionOnly => 'Subscription only (0% commission)',
            self::CommissionOnly => 'Commission only (no subscription)',
            self::SubscriptionCommission => 'Subscription + Commission',
        };
    }

    public function needsSubscription(): bool
    {
        return $this !== self::CommissionOnly;
    }

    public function chargesCommission(): bool
    {
        return $this !== self::SubscriptionOnly;
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $m): array => [$m->value => $m->label()])->all();
    }
}
