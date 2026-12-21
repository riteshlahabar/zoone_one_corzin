<?php

declare(strict_types=1);

namespace App\Banking;

/**
 * The answer to one IFSC lookup. The texts come from outside: trimmed to
 * length by the source, but still to be escaped wherever they are printed.
 */
final readonly class IfscLookup
{
    private function __construct(
        public IfscStatus $status,
        public string $bank = '',
        public string $branch = '',
        public string $city = '',
    ) {}

    public static function found(string $bank, string $branch, string $city): self
    {
        return new self(IfscStatus::Found, $bank, $branch, $city);
    }

    public static function notFound(): self
    {
        return new self(IfscStatus::NotFound);
    }

    public static function unavailable(): self
    {
        return new self(IfscStatus::Unavailable);
    }

    /** @return array{status: string, bank: string, branch: string, city: string} plain values: the cache keeps no objects */
    public function toArray(): array
    {
        return ['status' => $this->status->value, 'bank' => $this->bank, 'branch' => $this->branch, 'city' => $this->city];
    }

    /** What toArray() gave, or null when the cache holds anything else. */
    public static function fromCache(mixed $cached): ?self
    {
        $status = is_array($cached) ? IfscStatus::tryFrom((string) ($cached['status'] ?? '')) : null;

        return $status === null ? null : new self(
            $status,
            (string) ($cached['bank'] ?? ''),
            (string) ($cached['branch'] ?? ''),
            (string) ($cached['city'] ?? ''),
        );
    }
}
