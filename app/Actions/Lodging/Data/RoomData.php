<?php

declare(strict_types=1);

namespace App\Actions\Lodging\Data;

/** One room of a room type as the seller filled it in: a room it has (id), with its name now, or a new one (no id). */
final readonly class RoomData
{
    public function __construct(
        public string $name,
        public ?int $id = null,
    ) {}
}
