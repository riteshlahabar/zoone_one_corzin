<?php

declare(strict_types=1);

namespace App\WhatsApp\Data;

/**
 * How one /send ended. The outbox decides from this alone whether to retry,
 * so the split between "never left" and "may have left" is the whole point:
 * a message that may have gone is never resent by itself.
 */
enum SendOutcome: string
{
    case Sent = 'sent';
    /** 409: the number is not linked right now. Nothing left; safe to retry. */
    case NotConnected = 'not_connected';
    /** Connection refused, DNS, TLS: the request never reached the engine. */
    case Unreachable = 'unreachable';
    case WrongKey = 'wrong_key';
    case EngineKeyMissing = 'engine_key_missing';
    case NotSetUp = 'not_set_up';
    /** 422: the engine refused the number or text. Retrying will not help. */
    case Refused = 'refused';
    /** 500 after the key was accepted: WhatsApp failed the send. */
    case EngineError = 'engine_error';
    /** The request went out and no answer came back: it may have been sent. */
    case Unknown = 'unknown';

    /** The message certainly did not leave, and a later try may work. */
    public function isRetryable(): bool
    {
        return in_array($this, [self::NotConnected, self::Unreachable, self::WrongKey, self::EngineKeyMissing, self::NotSetUp], true);
    }

    /** Our own short words for the log. Never the engine's raw reply. */
    public function label(): string
    {
        return match ($this) {
            self::Sent => 'Sent',
            self::NotConnected => 'WhatsApp not connected',
            self::Unreachable => 'Service not reachable',
            self::WrongKey => 'Wrong API key',
            self::EngineKeyMissing => 'Service has no API key',
            self::NotSetUp => 'WhatsApp not set up',
            self::Refused => 'Number or text refused',
            self::EngineError => 'WhatsApp could not send it',
            self::Unknown => 'No answer — may have been sent',
        };
    }
}
