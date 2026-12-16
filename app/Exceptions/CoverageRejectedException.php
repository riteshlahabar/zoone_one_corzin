<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/** A coverage pick that is not in the pincode master. Names the field it is about. */
final class CoverageRejectedException extends RuntimeException
{
    public function __construct(public readonly string $field, string $message)
    {
        parent::__construct($message);
    }

    public static function unknownState(string $state): self
    {
        return new self('states', "{$state} is not a state we have pincodes for. Choose one from the list.");
    }

    public static function unknownCity(string $city, string $state): self
    {
        return new self('cities', "{$city}, {$state} is not in our pincode list. Choose a city from the suggestions.");
    }

    public static function unknownPincode(string $pincode): self
    {
        return new self('pincodes', "Pincode {$pincode} is not in our list yet. Choose one from the suggestions, or pick its city, its state or All India.");
    }
}
