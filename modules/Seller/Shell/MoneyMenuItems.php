<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Models\Seller;

/** The sidebar's Earnings and Wallet groups. A store that takes only enquiries has no money here (StoreTrades). */
final class MoneyMenuItems
{
    public function __construct(private readonly StoreTrades $trades) {}

    /** @return list<array<string, mixed>> */
    public function for(Seller $seller): array
    {
        if (! $this->trades->earns($seller)) {
            return [];
        }

        return [
            [
                'label' => 'Earnings',
                'icon' => 'charts',
                'active' => 'seller.payout.*',
                'children' => [
                    ['label' => 'Summary', 'route' => 'seller.payout.index', 'active' => 'seller.payout.index'],
                    // The statement lists orders only: a service store sees it while it has any.
                    ...($this->trades->takesOrders($seller) ? [['label' => 'Statements', 'route' => 'seller.payout.statements', 'active' => 'seller.payout.statements']] : []),
                ],
            ],
            [
                'label' => 'Wallet',
                'icon' => 'price',
                'active' => 'seller.wallet.*',
                'children' => [
                    ['label' => 'Balance & ledger', 'route' => 'seller.wallet.index', 'active' => 'seller.wallet.index'],
                    ['label' => 'Withdrawals', 'route' => 'seller.wallet.withdrawals', 'active' => ['seller.wallet.withdrawals', 'seller.wallet.withdraw']],
                    ['label' => 'Bank details', 'route' => 'seller.wallet.bank', 'active' => 'seller.wallet.bank'],
                ],
            ],
        ];
    }
}
