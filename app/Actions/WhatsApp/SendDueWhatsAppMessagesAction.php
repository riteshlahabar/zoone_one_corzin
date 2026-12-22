<?php

declare(strict_types=1);

namespace App\Actions\WhatsApp;

use App\Models\WhatsAppMessage;
use App\Repositories\Contracts\WhatsAppMessageRepositoryContract;
use App\Support\IstDate;
use App\WhatsApp\Contracts\WhatsAppGateway;
use App\WhatsApp\Data\SendOutcome;
use Illuminate\Support\Str;

/**
 * One scheduler run of the outbox: a small batch, a pause between messages
 * so WhatsApp does not take the number for a spammer, and a time budget so a
 * run ends well inside the minute.
 *
 *  - Engine not linked: nothing is touched and no attempt is counted, so a
 *    short outage loses nothing. Rows still waiting after STALE_HOURS are
 *    dropped as stale: "your order is out for delivery" a day late is wrong.
 *  - Each row is claimed by a guarded update before it is sent, so two runs
 *    at once never send one row twice.
 *  - "Never left" outcomes retry with a growing wait, up to MAX_ATTEMPTS.
 *    "May have left" (timeout after the request went out) becomes 'unknown'
 *    and is never resent by itself.
 */
final class SendDueWhatsAppMessagesAction
{
    public const BATCH = 10;

    public const PAUSE_MS = 3000;

    public const BUDGET_SECONDS = 40;

    public const STALE_HOURS = 6;

    public const MAX_ATTEMPTS = 5;

    /** A run that died mid-send leaves rows in 'sending'; after this they are 'unknown'. */
    public const ABANDONED_MINUTES = 10;

    /** Minutes to wait before attempt 2, 3, 4, 5. */
    private const BACKOFF = [1, 2, 5, 10];

    public function __construct(
        private readonly WhatsAppGateway $gateway,
        private readonly WhatsAppMessageRepositoryContract $outbox,
    ) {}

    /** @return array<string, int|string> counts for the command's one-line summary */
    public function run(int $pauseMs = self::PAUSE_MS): array
    {
        $result = ['sent' => 0, 'retry' => 0, 'failed' => 0, 'unknown' => 0, 'stale' => 0, 'note' => ''];

        if (! $this->gateway->isConfigured()) {
            return ['note' => 'WhatsApp is not set up'] + $result;
        }

        $now = IstDate::now();
        $result['stale'] = $this->outbox->markStale($now->subHours(self::STALE_HOURS));
        $result['unknown'] += $this->outbox->releaseAbandoned($now->subMinutes(self::ABANDONED_MINUTES));

        $ids = $this->outbox->dueIds(self::BATCH);

        if ($ids === []) {
            return $result;
        }

        if (! $this->gateway->status()->isConnected()) {
            return ['note' => 'WhatsApp is not connected; '.count($ids).' waiting'] + $result;
        }

        $started = microtime(true);
        $first = true;

        foreach ($ids as $id) {
            if (microtime(true) - $started > self::BUDGET_SECONDS) {
                break;
            }

            $row = $this->outbox->claim($id, (string) Str::uuid());

            if ($row === null) {
                continue;
            }

            if (! $first && $pauseMs > 0) {
                usleep($pauseMs * 1000);
            }

            $first = false;
            $outcome = $this->gateway->send((string) $row->phone, (string) $row->body);
            $key = $this->settle($row, $outcome);
            $result[$key]++;

            // The engine went away mid-batch: the rest would fail the same way.
            if (in_array($outcome, [SendOutcome::NotConnected, SendOutcome::Unreachable], true)) {
                break;
            }
        }

        return $result;
    }

    /** Records the outcome on the row; returns the summary bucket it falls in. */
    private function settle(WhatsAppMessage $row, SendOutcome $outcome): string
    {
        if ($outcome === SendOutcome::Sent) {
            $this->outbox->finish($row, WhatsAppMessage::SENT);

            return 'sent';
        }

        if ($outcome === SendOutcome::Unknown) {
            $this->outbox->finish($row, WhatsAppMessage::UNKNOWN, $outcome->label());

            return 'unknown';
        }

        if ($outcome->isRetryable() && $row->attempts < self::MAX_ATTEMPTS) {
            $wait = self::BACKOFF[max(0, min($row->attempts, count(self::BACKOFF)) - 1)];
            $this->outbox->retryLater($row, IstDate::now()->addMinutes($wait), $outcome->label());

            return 'retry';
        }

        $this->outbox->finish($row, WhatsAppMessage::FAILED, $outcome->label());

        return 'failed';
    }
}
