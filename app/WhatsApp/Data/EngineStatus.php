<?php

declare(strict_types=1);

namespace App\WhatsApp\Data;

/** The engine's state plus the linked number — the only two facts kept from /status. */
final readonly class EngineStatus
{
    public function __construct(
        public EngineState $state,
        public ?string $number = null,
    ) {}

    public function isConnected(): bool
    {
        return $this->state === EngineState::Connected;
    }
}
