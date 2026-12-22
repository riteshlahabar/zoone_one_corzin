<?php

declare(strict_types=1);

namespace App\Actions\WhatsApp;

use App\WhatsApp\Contracts\WhatsAppGateway;
use App\WhatsApp\Data\SendOutcome;
use App\WhatsApp\WhatsAppNumber;
use Illuminate\Support\Facades\Log;

/**
 * The admin's test message, sent at once and not kept in the outbox. The
 * caller rate-limits it; the log keeps only who sent a test and the outcome,
 * never the number or the text.
 */
final class SendWhatsAppTestAction
{
    public function __construct(private readonly WhatsAppGateway $gateway) {}

    public function handle(string $phone, string $message, ?int $adminId = null): SendOutcome
    {
        $number = WhatsAppNumber::forEngine($phone);

        $outcome = $number === null
            ? SendOutcome::Refused
            : $this->gateway->send($number, trim($message));

        Log::info('WhatsApp test message.', ['admin_id' => $adminId, 'outcome' => $outcome->value]);

        return $outcome;
    }
}
