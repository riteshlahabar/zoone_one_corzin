<?php

declare(strict_types=1);

namespace Modules\Seller\Auth\Livewire;

use App\Enums\SellerStatus;
use App\Models\Seller;
use App\Models\SellerAccount;
use Modules\Seller\Account\KycPaperState;

/**
 * The four steps a new store walks — registered, documents, admin review,
 * approved — and where this store stands on each, for the status page's
 * tracker. Derived from status and KYC states, never stored.
 */
final class ApprovalSteps
{
    public const DONE = 'done';

    public const CURRENT = 'current';

    public const TODO = 'todo';

    public const BLOCKED = 'blocked';

    /**
     * @param  list<array{type: mixed, state: KycPaperState}>  $requirements
     * @param  bool  $approved  AccountKycStatus says approved, with every required paper still verified
     * @return list<array{label: string, hint: string, state: string}>
     */
    public function for(Seller|SellerAccount $seller, array $requirements, bool $approved): array
    {
        $uploaded = collect($requirements)->every(fn (array $row): bool => $row['state'] !== KycPaperState::Missing);
        $blocked = ! in_array($seller->status, [SellerStatus::Pending, SellerStatus::Approved], true);

        return [
            ['label' => 'Registered', 'hint' => 'Account created', 'state' => self::DONE],
            [
                'label' => 'Documents',
                'hint' => $uploaded ? 'KYC papers uploaded' : 'Upload your KYC papers',
                'state' => $uploaded ? self::DONE : self::CURRENT,
            ],
            [
                'label' => 'Admin review',
                'hint' => $blocked ? $seller->status->label() : 'Papers and store checked',
                'state' => match (true) {
                    $approved => self::DONE,
                    $blocked => self::BLOCKED,
                    $uploaded => self::CURRENT,
                    default => self::TODO,
                },
            ],
            ['label' => 'Approved', 'hint' => 'Start selling', 'state' => $approved ? self::DONE : self::TODO],
        ];
    }
}
