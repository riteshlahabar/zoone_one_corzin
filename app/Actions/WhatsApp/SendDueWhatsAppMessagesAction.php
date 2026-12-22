<?php

declare(strict_types=1);

namespace App\Actions\WhatsApp;

use App\Repositories\Contracts\WhatsAppMessageRepositoryContract;
use App\Support\IstDate;
use App\WhatsApp\Contracts\WhatsAppGateway;
use App\WhatsApp\Data\SendOutcome;

/**
 * One scheduler run of the outbox, every 10 seconds. Most messages already
 * went out the moment they were queued (SendWhatsAppMessagesNowAction); this
 * is the backup for anything that missed: engine down, a retry come due, a
 * request that died before it could send.
 *
 *  - Engine not linked: nothing is touched and no attempt is counted, so a
 *    short outage loses nothing. Rows still waiting after STALE_HOURS are
 *    dropped as stale: "your order is out for delivery" a day late is wrong.
 *  - A small batch and a time budget that fit the 10-second tick: no new send
 *    starts after BUDGET_SECONDS. One send can still take the engine timeout,
 *    so a slow run only delays the next tick; the scheduler runs ticks one
 *    after another and withoutOverlapping() keeps a second process out.
 *  - No pause between messages (owner's decision, 22/12/2026).
 */
final class SendDueWhatsAppMessagesAction
{
    public const BATCH = 10;

    public const BUDGET_SECONDS = 5;

    public const STALE_HOURS = 6;

    /** A run that died mid-send leaves rows in 'sending'; after this they are 'unknown'. */
    public const ABANDONED_MINUTES = 10;

    public function __construct(
        private readonly WhatsAppGateway $gateway,
        private readonly WhatsAppMessageRepositoryContract $outbox,
        private readonly SendOneWhatsAppMessageAction $sendOne,
    ) {}

    /** @return array<string, int|string> counts for the command's one-line summary */
    public function run(): array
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

        foreach ($ids as $id) {
            if (microtime(true) - $started > self::BUDGET_SECONDS) {
                break;
            }

            $sent = $this->sendOne->handle($id);

            if ($sent === null) {
                continue;
            }

            $result[$sent['bucket']]++;

            // The engine went away mid-batch: the rest would fail the same way.
            if (in_array($sent['outcome'], [SendOutcome::NotConnected, SendOutcome::Unreachable], true)) {
                break;
            }
        }

        return $result;
    }
}
