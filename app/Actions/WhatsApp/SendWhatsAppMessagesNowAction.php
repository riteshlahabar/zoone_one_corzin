<?php

declare(strict_types=1);

namespace App\Actions\WhatsApp;

use App\Repositories\Contracts\WhatsAppMessageRepositoryContract;
use App\WhatsApp\Data\SendOutcome;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

use function Illuminate\Support\defer;

/**
 * Sends a queued message the moment its change is saved, like the login code,
 * without making the customer wait for it.
 *
 *  - Only after the transaction commits: a rolled-back order or booking has
 *    no row, and DB::afterCommit drops this callback with it.
 *  - Then after the response: defer() runs once the page has gone to the
 *    browser (Symfony calls fastcgi_finish_request or, on LiteSpeed,
 *    litespeed_finish_request first), after an artisan command, or after a
 *    queued job.
 *  - The row is claimed exactly as the scheduler claims it, so this and the
 *    10-second backup run never both send it.
 *  - The first message that does not go stops the rest for this request, so a
 *    down or slow engine costs one timeout at most. The scheduler picks up
 *    whatever is left; a retry keeps its normal wait.
 *
 * Bound as scoped (one per request or job): it remembers the keys queued in it.
 */
final class SendWhatsAppMessagesNowAction
{
    /** @var list<string> dedupe keys committed in this request, in order */
    private array $keys = [];

    public function __construct(
        private readonly WhatsAppMessageRepositoryContract $outbox,
        private readonly SendOneWhatsAppMessageAction $sendOne,
    ) {}

    /** Called inside the change's transaction, right after its row is written. */
    public function afterCommit(string $dedupeKey): void
    {
        DB::afterCommit(function () use ($dedupeKey): void {
            $this->keys[] = $dedupeKey;

            // Same name each time, so one flush runs however many were queued.
            defer(fn () => $this->flush(), 'whatsapp-send-now-'.spl_object_id($this), always: true);
        });
    }

    /** Sends the remembered rows, oldest first. Runs after the response. */
    public function flush(): void
    {
        $keys = $this->keys;
        $this->keys = [];

        foreach ($keys as $key) {
            $id = $this->outbox->dueIdFor($key);

            if ($id === null) {
                continue;
            }

            try {
                $sent = $this->sendOne->handle($id);
            } catch (Throwable $e) {
                Log::warning('WhatsApp message could not be sent right away; the scheduler will try.', [
                    'whatsapp_message_id' => $id,
                    'error' => $e::class,
                ]);

                return;
            }

            if ($sent !== null && $sent['outcome'] !== SendOutcome::Sent) {
                return;
            }
        }
    }
}
