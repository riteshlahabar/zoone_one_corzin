<?php

declare(strict_types=1);

namespace App\Pictures;

/** A picture ready to be stored: newly encoded bytes and what they are. */
final readonly class ReducedPicture
{
    /**
     * @param  'jpg'|'png'|'webp'  $extension
     * @param  self|null  $small  its small copy for lists and cards, when it has one
     */
    public function __construct(
        public string $bytes,
        public string $extension,
        public int $width,
        public int $height,
        public ?self $small = null,
    ) {}

    public function withSmall(?self $small): self
    {
        return new self($this->bytes, $this->extension, $this->width, $this->height, $small);
    }

    public function mime(): string
    {
        return $this->extension === 'jpg' ? 'image/jpeg' : 'image/'.$this->extension;
    }

    public function size(): int
    {
        return strlen($this->bytes);
    }
}
