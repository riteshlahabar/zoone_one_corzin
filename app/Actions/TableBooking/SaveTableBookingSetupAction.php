<?php

declare(strict_types=1);

namespace App\Actions\TableBooking;

use App\Actions\TableBooking\Concerns\ClaimsATable;
use App\Exceptions\TableBookingRefusedException;
use App\Models\TableBookingSession;
use App\Models\TableBookingSetting;
use App\TableBooking\SessionTimes;
use App\TableBooking\TableBookingSettings;
use Illuminate\Support\Facades\DB;

/**
 * Saves how one restaurant takes bookings: the switches and the whole week of
 * sessions. The seller id comes from the signed-in store. Bookings already
 * made keep their time and table.
 */
final class SaveTableBookingSetupAction
{
    use ClaimsATable;

    /** @param  array<int, list<array{opens: string, closes: string}>>  $week  by ISO weekday, times as H:i */
    public function handle(int $sellerId, TableBookingSettings $settings, array $week): void
    {
        if (! in_array($settings->holdMinutes, TableBookingSettings::HOLD_OPTIONS, true)) {
            throw new TableBookingRefusedException('Choose one of the listed times.', 'holdMinutes');
        }

        $problems = SessionTimes::problems($week, $settings->holdMinutes);

        if ($problems !== []) {
            throw new TableBookingRefusedException(reset($problems), (string) array_key_first($problems));
        }

        DB::transaction(function () use ($sellerId, $settings, $week): void {
            $this->lockStore($sellerId);
            TableBookingSetting::query()->updateOrCreate(['seller_id' => $sellerId], [
                'is_enabled' => $settings->enabled,
                'auto_confirm' => $settings->autoConfirm,
                'hold_minutes' => $settings->holdMinutes,
            ]);
            TableBookingSession::query()->where('seller_id', $sellerId)->delete();

            foreach ($week as $weekday => $sessions) {
                foreach ($sessions as $session) {
                    TableBookingSession::query()->create([
                        'seller_id' => $sellerId,
                        'weekday' => $weekday,
                        'opens_at' => $session['opens'].':00',
                        'closes_at' => $session['closes'].':00',
                    ]);
                }
            }
        });
    }
}
