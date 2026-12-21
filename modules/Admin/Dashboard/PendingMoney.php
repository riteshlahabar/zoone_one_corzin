<?php

declare(strict_types=1);

namespace Modules\Admin\Dashboard;

use App\Enums\PayoutStatus;
use App\Enums\RefundRequestStatus;
use App\Enums\WithdrawalStatus;
use App\Models\Payout;
use App\Models\RefundRequest;
use App\Repositories\Contracts\PaymentRepositoryContract;
use App\Repositories\Contracts\PayoutRepositoryContract;
use App\Repositories\Contracts\RefundRequestRepositoryContract;
use App\Repositories\Contracts\WithdrawalRepositoryContract;
use App\Support\Money;
use Illuminate\Support\Collection;

/**
 * The dashboard's "Payments and refunds waiting for you": what is pending now,
 * whatever period is chosen. Display only — each figure links to the screen
 * where the admin already pays, decides or refunds.
 */
final class PendingMoney
{
    public function __construct(
        private readonly PayoutRepositoryContract $payouts,
        private readonly WithdrawalRepositoryContract $withdrawals,
        private readonly RefundRequestRepositoryContract $refunds,
        private readonly PaymentRepositoryContract $payments,
    ) {}

    /** @return list<array{label: string, value: string, hint: string, icon: string, tone: string, href: string}> */
    public function tiles(): array
    {
        $tiles = [
            $this->tile('Pending settlements', $this->payouts->pendingCount(), $this->payouts->pendingTotal(), 'to pay to stores',
                'fa-money-bill-transfer', route('admin.payout.index', ['f' => ['status' => PayoutStatus::Pending->value]])),
            $this->tile('Withdrawal requests', $this->withdrawals->pendingCount(), $this->withdrawals->pendingTotal(), 'requested, not approved yet',
                'fa-wallet', route('admin.wallet.withdrawals', ['f' => ['status' => WithdrawalStatus::Pending->value]])),
            $this->tile('Refund requests', $this->refunds->pendingCount(), $this->refunds->pendingFigure(), 'requested, not approved yet',
                'fa-rotate-left', route('admin.refund.index', ['f' => ['status' => RefundRequestStatus::Pending->value]])),
        ];

        foreach ($this->payments->heldOnStoppedOrders() as $held) {
            $tiles[] = $this->tile($held['status']->label().' orders to refund', $held['count'], $held['amount'], 'paid online, not refunded',
                'fa-ban', route('admin.order.index', ['f' => ['status' => $held['status']->value, 'payment' => 'online_paid']]));
        }

        return $tiles;
    }

    /** @return Collection<int, Payout> */
    public function payouts(int $limit): Collection
    {
        return $this->payouts->oldestPending($limit);
    }

    /** @return Collection<int, RefundRequest> */
    public function refunds(int $limit): Collection
    {
        return $this->refunds->oldestPending($limit);
    }

    /** @return array{label: string, value: string, hint: string, icon: string, tone: string, href: string} */
    private function tile(string $label, int $count, Money $amount, string $waiting, string $icon, string $href): array
    {
        return [
            'label' => $label,
            'value' => $amount->format(),
            'hint' => $count > 0 ? "{$count} {$waiting}" : 'Nothing pending',
            'icon' => $icon,
            'tone' => $count > 0 ? 'warning' : 'success',
            'href' => $href,
        ];
    }
}
