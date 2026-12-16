<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Booking\BookingMoneyAudit;
use App\Models\SellerLedgerEntry;
use App\Support\IstDate;
use App\Support\Money;
use Illuminate\Console\Command;

/** Lists, and never changes, the bookings BookingMoneyAudit finds. */
final class ListBookingsWithWrongMoney extends Command
{
    protected $signature = 'bookings:check-money';

    protected $description = 'List bookings whose commission, payout or online payment does not match their price (read-only)';

    public function handle(BookingMoneyAudit $audit): int
    {
        $findings = $audit->findings();

        if ($findings->isEmpty()) {
            $this->info('Every confirmed, started and completed booking has the right figures.');

            return self::SUCCESS;
        }

        $this->table(
            ['Booking', 'Status', 'Completed', 'Store', 'Total', 'Commission', 'Should be', 'Payout', 'Should be', 'Paid online', 'Wallet', 'Settled', 'Why'],
            $findings->map(fn (array $row): array => [
                $row['booking']->reference,
                $row['booking']->status->label(),
                $row['booking']->completed_at === null ? '' : IstDate::dateTime($row['booking']->completed_at),
                $row['booking']->seller?->store_name,
                $this->money((int) $row['booking']->total_paise),
                $this->money((int) $row['booking']->commission_paise),
                $this->money($row['expected']['commission_paise']),
                $this->money((int) $row['booking']->seller_payout_paise),
                $this->money($row['expected']['seller_payout_paise']),
                $row['paid_online'] === null ? '' : $this->money($row['paid_online']),
                $this->wallet($row['wallet']),
                $row['settled'] ? 'Yes' : 'No',
                implode('; ', $row['reasons']),
            ])->all(),
        );
        $this->info($findings->count().' booking(s) listed; nothing was changed.');

        return self::SUCCESS;
    }

    private function wallet(?SellerLedgerEntry $entry): string
    {
        return $entry === null ? '' : $entry->direction->value.' '.$this->money((int) $entry->amount_paise);
    }

    private function money(int $paise): string
    {
        return Money::fromPaise($paise)->format();
    }
}
