<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\WhatsApp\SendDueWhatsAppMessagesAction;
use Illuminate\Console\Command;

/**
 * The backup sender for the WhatsApp outbox, a small batch per run. Messages
 * normally go out the moment they are queued; this, scheduled every 10
 * seconds in routes/console.php, sends whatever that missed (shared hosting:
 * no worker, the cron is the queue). Safe to run twice at once: each row is
 * claimed before it is sent.
 */
final class SendWhatsAppMessages extends Command
{
    protected $signature = 'whatsapp:send';

    protected $description = 'Send due WhatsApp messages from the outbox';

    public function handle(SendDueWhatsAppMessagesAction $send): int
    {
        $r = $send->run();

        $this->info(sprintf(
            'Sent %d, retry later %d, failed %d, unknown %d, stale %d.%s',
            $r['sent'], $r['retry'], $r['failed'], $r['unknown'], $r['stale'],
            $r['note'] !== '' ? ' '.$r['note'].'.' : '',
        ));

        return self::SUCCESS;
    }
}
