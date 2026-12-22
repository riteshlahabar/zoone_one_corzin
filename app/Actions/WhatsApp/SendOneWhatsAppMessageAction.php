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
 * Sends one outbox row: claim, send, record. Used by the instant send right
 * after an order or booking change and by the scheduler's backup run, so both
 * follow the same rules.
 *
 *  - The row is claimed by a guarded update before it is sent, so the instant
 *    send and a scheduler run (or two runs) never send one row twice.
 *  - "Never left" outcomes retry with a growing wait, up to MAX_ATTEMPTS.
 *    "May have left" (timeout after the request went out) becomes 'unknown'
 *    and is never resent by itself.
 */
final class SendOneWhatsAppMessageAction
{
    public const MAX_ATTEMPTS = 5;

    /** Minutes to wait before attempt 2, 3, 4, 5. */
    private const BACKOFF = [1, 2, 5, 10];

    public function __construct(
        private readonly WhatsAppGateway $gateway,
        private readonly WhatsAppMessageRepositoryContract $outbox,
    ) {}

    /**
     * Null when the row is not due or someone else already has it.
     *
     * @return array{bucket: string, outcome: SendOutcome}|null
     */
    public function handle(int $id): ?array
    {
        $row = $this->outbox->claim($id, (string) Str::uuid());

        if ($row === null) {
            return null;
        }

        $outcome = $this->gateway->send((string) $row->phone, (string) $row->body);

        return ['bucket' => $this->settle($row, $outcome), 'outcome' => $outcome];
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
