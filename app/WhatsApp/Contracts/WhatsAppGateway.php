<?php

declare(strict_types=1);

namespace App\WhatsApp\Contracts;

use App\WhatsApp\Data\EngineReply;
use App\WhatsApp\Data\EngineStatus;
use App\WhatsApp\Data\QrCode;
use App\WhatsApp\Data\SendOutcome;

/**
 * The owner's WhatsApp engine. No method throws: every failure is a typed
 * result, so a message can never break an order, a booking or a sign-in.
 */
interface WhatsAppGateway
{
    public function isConfigured(): bool;

    public function status(): EngineStatus;

    public function qr(): QrCode;

    /**
     * @param  string  $phone  91 + 10 digits (WhatsAppNumber::forEngine)
     * @param  int|null  $timeout  seconds; null = the configured timeout
     */
    public function send(string $phone, string $message, ?int $timeout = null): SendOutcome;

    public function restart(): EngineReply;

    public function logout(): EngineReply;
}
