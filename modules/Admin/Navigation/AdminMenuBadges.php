<?php

declare(strict_types=1);

namespace Modules\Admin\Navigation;

use App\Repositories\Contracts\ItemRepositoryContract;
use App\Repositories\Contracts\PayoutRepositoryContract;
use App\Repositories\Contracts\ProductApprovalRepositoryContract;
use App\Repositories\Contracts\RefundRequestRepositoryContract;
use App\Repositories\Contracts\ReviewRepositoryContract;
use App\Repositories\Contracts\SellerActivityRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Repositories\Contracts\StorePublishRepositoryContract;
use App\Repositories\Contracts\SubscriptionRepositoryContract;

/**
 * The counters shown as badges on the admin sidebar. Each returns the count as
 * a string, or null when there is nothing waiting so no badge is drawn.
 */
final class AdminMenuBadges
{
    public function __construct(
        private readonly SellerRepositoryContract $sellers,
        private readonly ItemRepositoryContract $items,
        private readonly PayoutRepositoryContract $payouts,
        private readonly SubscriptionRepositoryContract $subscriptions,
        private readonly SellerActivityRepositoryContract $activity,
        private readonly ReviewRepositoryContract $reviews,
        private readonly RefundRequestRepositoryContract $refunds,
        private readonly ProductApprovalRepositoryContract $approvals,
        private readonly StorePublishRepositoryContract $storePublishing,
    ) {}

    /** Pending applications waiting on a decision, or null when there are none. */
    public function pendingBadge(): ?string
    {
        $pending = $this->sellers->pendingKycCount();

        return $pending > 0 ? (string) $pending : null;
    }

    /**
     * Settlements built and not yet sent. Amber: the money is owed to a store
     * on an agreed cycle rather than overdue the moment the row appears.
     */
    public function unpaidBadge(): ?string
    {
        $unpaid = $this->payouts->pendingCount();

        return $unpaid > 0 ? (string) $unpaid : null;
    }

    /** Plan requests waiting on a payment check, or null when there are none. */
    public function subscriptionBadge(): ?string
    {
        $pending = $this->subscriptions->pendingCount();

        return $pending > 0 ? (string) $pending : null;
    }

    /** Stores the inactivity sweep has taken out of trading, or null when none. */
    public function inactiveBadge(): ?string
    {
        $inactive = $this->activity->inactiveCount();

        return $inactive > 0 ? (string) $inactive : null;
    }

    /** Refund requests waiting on a decision, or null when none. */
    public function refundBadge(): ?string
    {
        $pending = $this->refunds->pendingCount();

        return $pending > 0 ? (string) $pending : null;
    }

    /** New products and changes to live ones waiting for approval, or null when none. */
    public function productBadge(): ?string
    {
        $waiting = $this->approvals->waitingCount();

        return $waiting > 0 ? (string) $waiting : null;
    }

    /** Stores waiting for approval to be published, or null when none. */
    public function storePublishBadge(): ?string
    {
        $waiting = $this->storePublishing->waitingCount();

        return $waiting > 0 ? (string) $waiting : null;
    }

    /** 1–3★ reviews waiting for a decision, or null when none. */
    public function reviewBadge(): ?string
    {
        $pending = $this->reviews->pendingCount();

        return $pending > 0 ? (string) $pending : null;
    }
}
