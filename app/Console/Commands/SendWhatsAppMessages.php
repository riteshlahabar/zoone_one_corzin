<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\WhatsApp\SendDueWhatsAppMessagesAction;
use Illuminate\Console\Command;

/**
 * Sends the WhatsApp outbox, a small batch per run. Scheduled every minute
 * in routes/console.php (shared hosting: no worker, the cron is the queue).
 * Safe to run twice at once: each row is claimed before it is sent.
 */
final class SendWhatsAppMessages extends Command
{
    protected $signature = 'whatsapp:send {--no-pause : Do not wait between messages (local testing only)}';

    protected $description = 'Send due WhatsApp messages from the outbox';

    public function handle(SendDueWhatsAppMessagesAction $send): int
    {
        $pause = $this->option('no-pause') && ! app()->isProduction() ? 0 : SendDueWhatsAppMessagesAction::PAUSE_MS;
        $r = $send->run($pause);

        $this->info(sprintf(
            'Sent %d, retry later %d, failed %d, unknown %d, stale %d.%s',
            $r['sent'], $r['retry'], $r['failed'], $r['unknown'], $r['stale'],
            $r['note'] !== '' ? ' '.$r['note'].'.' : '',
        ));

        return self::SUCCESS;
    }
}
