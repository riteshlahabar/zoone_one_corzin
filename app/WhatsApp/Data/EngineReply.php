<?php

declare(strict_types=1);

namespace App\WhatsApp\Data;

/** The answer to Restart or Log out, in our own words. */
final readonly class EngineReply
{
    public function __construct(
        public bool $ok,
        public string $message,
    ) {}
}
