<?php

declare(strict_types=1);

namespace App\Actions\Booking\Data;

/** What a customer typed to a store. A petrol pump reads only the message; a trader reads all of it. */
final readonly class StoreEnquiryData
{
    /** @param  ?int  $productId  null means "Other / Multiple products" */
    public function __construct(
        public ?string $message = null,
        public ?int $productId = null,
        public ?string $quantity = null,
        public ?string $grade = null,
        public ?string $place = null,
    ) {}

    /** @param  array<string, mixed>  $typed  message, product, quantity, grade, place */
    public static function fromArray(array $typed): self
    {
        $text = function (string $key) use ($typed): ?string {
            $value = trim((string) ($typed[$key] ?? ''));

            return $value === '' ? null : $value;
        };

        return new self($text('message'), ((int) ($typed['product'] ?? 0)) ?: null, $text('quantity'), $text('grade'), $text('place'));
    }
}
