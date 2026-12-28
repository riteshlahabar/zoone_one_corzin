<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/** Coverage that cannot be saved: a pick that is not real, or a store that has no areas. Names the field it is about. */
final class CoverageRejectedException extends RuntimeException
{
    public function __construct(public readonly string $field, string $message)
    {
        parent::__construct($message);
    }

    public static function pickupOnly(): self
    {
        return new self('states', 'A pickup-only shop needs no delivery areas. Turn on Home delivery in My store → Profile to choose them.');
    }

    public static function unknownState(string $state): self
    {
        return new self('states', "{$state} is not a state or union territory of India. Choose one from the list.");
    }

    public static function unknownCity(string $city, string $state): self
    {
        return new self('cities', "{$city}, {$state} is not a city in our list. Untick it, then choose its district from the list or add its pincodes.");
    }

    public static function unknownPincode(string $pincode): self
    {
        return new self('pincodes', "Pincode {$pincode} is new to ZooneOne. Enter its city and state to add it.");
    }
}
