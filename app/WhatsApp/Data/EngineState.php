<?php

declare(strict_types=1);

namespace App\WhatsApp\Data;

/**
 * What the admin screen can say about the engine, in plain words. The raw
 * reply is never kept: /status carries server paths and settings.
 */
enum EngineState: string
{
    case NotSetUp = 'not_set_up';
    case Unreachable = 'unreachable';
    case WrongKey = 'wrong_key';
    case EngineKeyMissing = 'engine_key_missing';
    case Connected = 'connected';
    case WaitingForScan = 'waiting_for_scan';
    case Starting = 'starting';
    case LoggedOut = 'logged_out';
    case NeedsAttention = 'needs_attention';

    /** The engine's own state word, mapped onto ours. */
    public static function fromEngine(bool $connected, string $state): self
    {
        if ($connected) {
            return self::Connected;
        }

        return match ($state) {
            'qr' => self::WaitingForScan,
            'starting', 'reconnecting', 'ready' => self::Starting,
            'logged_out' => self::LoggedOut,
            default => self::NeedsAttention,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::NotSetUp => 'Not set up',
            self::Unreachable => 'Service not reachable',
            self::WrongKey => 'Wrong API key',
            self::EngineKeyMissing => 'Service has no API key',
            self::Connected => 'Connected',
            self::WaitingForScan => 'Waiting for QR scan',
            self::Starting => 'Starting or reconnecting',
            self::LoggedOut => 'Logged out',
            self::NeedsAttention => 'Needs attention',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::NotSetUp => 'Set WHATSAPP_BASE_URL and WHATSAPP_API_KEY on the server. Until then nothing is sent.',
            self::Unreachable => 'The WhatsApp service did not answer. Check that it is running, then press Refresh.',
            self::WrongKey => 'The service refused the key. WHATSAPP_API_KEY must match the key set on the service.',
            self::EngineKeyMissing => 'The service itself has no API key set. Set it there, restart it, then refresh.',
            self::Connected => 'Messages are being sent from this number.',
            self::WaitingForScan => 'Scan the QR code below with the phone that owns the WhatsApp number.',
            self::Starting => 'The service is starting. This page checks again by itself.',
            self::LoggedOut => 'The phone was unlinked. Press Restart, then scan the new QR code.',
            self::NeedsAttention => 'The service reported a problem. Press Restart; if that does not help, Log out and scan again.',
        };
    }

    public function colour(): string
    {
        return match ($this) {
            self::Connected => 'success',
            self::WaitingForScan, self::Starting => 'warning',
            self::NotSetUp => 'secondary',
            default => 'danger',
        };
    }

    /** Worth asking for a QR code in this state. */
    public function mayShowQr(): bool
    {
        return in_array($this, [self::WaitingForScan, self::Starting, self::LoggedOut, self::NeedsAttention], true);
    }

    /** The engine answered with our key, so Restart and Log out make sense. */
    public function isReachable(): bool
    {
        return ! in_array($this, [self::NotSetUp, self::Unreachable, self::WrongKey, self::EngineKeyMissing], true);
    }
}
