<?php

declare(strict_types=1);

namespace App\Pictures;

/** A picture ready to be stored: newly encoded bytes and what they are. */
final readonly class ReducedPicture
{
    /** @param  'jpg'|'png'|'webp'  $extension */
    public function __construct(
        public string $bytes,
        public string $extension,
        public int $width,
        public int $height,
    ) {}

    public function mime(): string
    {
        return $this->extension === 'jpg' ? 'image/jpeg' : 'image/'.$this->extension;
    }

    public function size(): int
    {
        return strlen($this->bytes);
    }
}
