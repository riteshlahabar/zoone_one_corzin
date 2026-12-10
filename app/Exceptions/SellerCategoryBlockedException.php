<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * A seller-category change the domain refuses. `field` names the form field
 * the message belongs under, so the screen can highlight it.
 */
final class SellerCategoryBlockedException extends RuntimeException
{
    public function __construct(string $message, public readonly string $field = 'name')
    {
        parent::__construct($message);
    }
}
