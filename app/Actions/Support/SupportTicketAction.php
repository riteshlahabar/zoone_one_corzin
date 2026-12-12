<?php

declare(strict_types=1);

namespace App\Actions\Support;

use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Requirements 10.1–10.5: open, reply to and close a support ticket. Kept
 * simple on purpose: a subject, a thread of messages and three statuses.
 */
final class SupportTicketAction
{
    public function open(User $user, string $raisedAs, ?int $sellerId, string $subject, string $body): SupportTicket
    {
        $subject = trim($subject);
        $body = trim($body);

        if (! in_array($raisedAs, ['customer', 'seller'], true) || $subject === '' || $body === '') {
            throw new InvalidArgumentException('Enter a subject and describe the problem.');
        }

        return DB::transaction(function () use ($user, $raisedAs, $sellerId, $subject, $body): SupportTicket {
            do {
                $reference = 'TKT-'.strtoupper(Str::random(8));
            } while (SupportTicket::query()->where('reference', $reference)->exists());

            $ticket = SupportTicket::query()->create([
                'reference' => $reference,
                'user_id' => $user->id,
                'raised_as' => $raisedAs,
                'seller_id' => $sellerId,
                'subject' => mb_substr($subject, 0, 150),
            ]);

            $ticket->messages()->create(['user_id' => $user->id, 'from_admin' => false, 'body' => mb_substr($body, 0, 5000)]);

            return $ticket;
        });
    }

    public function reply(SupportTicket $ticket, User $by, string $body, bool $fromAdmin): SupportTicket
    {
        $body = trim($body);

        if ($body === '') {
            throw new InvalidArgumentException('Write a message first.');
        }

        if ($ticket->isClosed() && ! $fromAdmin) {
            throw new InvalidArgumentException('This ticket is closed. Open a new one if you still need help.');
        }

        return DB::transaction(function () use ($ticket, $by, $body, $fromAdmin): SupportTicket {
            $ticket->messages()->create(['user_id' => $by->id, 'from_admin' => $fromAdmin, 'body' => mb_substr($body, 0, 5000)]);
            $ticket->forceFill(['status' => $fromAdmin ? SupportTicket::ANSWERED : SupportTicket::OPEN, 'closed_at' => null])->save();

            return $ticket->refresh();
        });
    }

    public function close(SupportTicket $ticket): SupportTicket
    {
        $ticket->forceFill(['status' => SupportTicket::CLOSED, 'closed_at' => now()])->save();

        return $ticket;
    }
}
